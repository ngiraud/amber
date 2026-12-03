<?php

declare(strict_types=1);

namespace App\Actions\ActivityReport;

use App\Actions\Action;
use App\Ai\Agents\ReportSummarizer;
use App\Exceptions\AiSummarizationException;
use App\Models\ActivityReport;
use App\Models\ActivityReportLine;
use App\Settings\AiSettings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Laravel\Ai\Exceptions\AiException;
use Laravel\Ai\Exceptions\InvalidApiKeyException;
use Laravel\Ai\Exceptions\ProviderOverloadedException;
use Laravel\Ai\Exceptions\RateLimitedException;
use Throwable;

class SummarizeReportLines extends Action
{
    protected const int LINES_PER_PROMPT = 7;

    /** Waits in milliseconds before retrying, long enough for a per-minute rate limit to reset. */
    protected const array RETRY_DELAYS = [5_000, 20_000, 40_000];

    public function __construct(
        protected readonly AiSettings $settings,
        protected readonly ReportSummarizer $agent,
    ) {}

    /**
     * Summaries are saved as they arrive, so a failure never discards those already written.
     *
     * @throws AiSummarizationException when some lines could not be summarized
     */
    public function handle(ActivityReport $report): void
    {
        if (! $this->settings->enabled) {
            return;
        }

        $this->settings->syncConfigApiKey();

        $lines = $report->lines->whereNotNull('description');

        if ($lines->isEmpty()) {
            return;
        }

        $failure = null;

        // Models sometimes skip lines of a batch: the second pass only asks for those.
        foreach ([1, 2] as $pass) {
            foreach ($lines->whereNull('summary')->chunk(self::LINES_PER_PROMPT) as $chunk) {
                try {
                    $this->summarize($chunk);
                } catch (AiException|InvalidApiKeyException $e) {
                    throw AiSummarizationException::fromAiException($e);
                } catch (Throwable $e) {
                    // The error may come from the content of this batch: the others can still succeed.
                    $failure = AiSummarizationException::fromUnexpected($e);
                }
            }

            if ($failure !== null) {
                throw $failure;
            }
        }

        $missing = $lines->whereNull('summary')->count();

        if ($missing > 0) {
            throw AiSummarizationException::incomplete($missing);
        }
    }

    /**
     * @param  Collection<int, ActivityReportLine>  $lines
     */
    protected function summarize(Collection $lines): void
    {
        $prompt = $lines->map(fn (ActivityReportLine $line) => sprintf(
            'ID: %s | Date: %s | Duration: %dmin | Context: %s',
            $line->id,
            $line->date->toDateString(),
            $line->minutes,
            $line->description,
        ))->implode("\n");

        $response = retry(
            self::RETRY_DELAYS,
            fn () => $this->agent->prompt(
                $prompt,
                provider: $this->settings->provider?->value,
                model: $this->settings->model,
            ),
            when: fn (Throwable $e): bool => $e instanceof RateLimitedException || $e instanceof ProviderOverloadedException,
        );

        /** @var array<int, array{id: string, summary: string}> $summaries */
        $summaries = $response['summaries'] ?? [];

        $linesById = $lines->keyBy('id');

        DB::transaction(function () use ($summaries, $linesById) {
            foreach ($summaries as $item) {
                $linesById->get($item['id'])?->update(['summary' => $item['summary']]);
            }
        });
    }
}
