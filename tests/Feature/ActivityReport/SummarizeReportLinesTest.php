<?php

declare(strict_types=1);

use App\Actions\ActivityReport\SummarizeReportLines;
use App\Ai\Agents\ReportSummarizer;
use App\Enums\AiProvider;
use App\Exceptions\AiSummarizationException;
use App\Models\ActivityReport;
use App\Models\ActivityReportLine;
use App\Settings\AiSettings;
use Illuminate\Support\Sleep;
use Laravel\Ai\Exceptions\AiException;
use Laravel\Ai\Exceptions\ProviderOverloadedException;
use Laravel\Ai\Exceptions\RateLimitedException;
use Laravel\Ai\Prompts\AgentPrompt;

pest()->group('actions', 'activity-report');

describe('SummarizeReportLines', function () {
    beforeEach(function () {
        Sleep::fake();

        $settings = app(AiSettings::class);
        $settings->enabled = true;
        $settings->summary_language = 'en';
        $settings->save();
    });

    it('does nothing when AI is disabled', function () {
        $settings = app(AiSettings::class);
        $settings->enabled = false;
        $settings->save();

        $report = ActivityReport::factory()->finalized()->create();
        ActivityReportLine::factory()->create(['activity_report_id' => $report->id, 'description' => 'Fixed bug']);

        ReportSummarizer::fake();

        SummarizeReportLines::make()->handle($report);

        ReportSummarizer::assertNeverPrompted();
    });

    it('does nothing when no lines have descriptions', function () {
        $report = ActivityReport::factory()->finalized()->create();
        ActivityReportLine::factory()->create(['activity_report_id' => $report->id, 'description' => null]);

        ReportSummarizer::fake();

        SummarizeReportLines::make()->handle($report);

        ReportSummarizer::assertNeverPrompted();
    });

    it('persists summaries returned by the agent', function () {
        $report = ActivityReport::factory()->finalized()->create();
        $line = ActivityReportLine::factory()->create([
            'activity_report_id' => $report->id,
            'description' => 'Implemented feature X',
        ]);

        ReportSummarizer::fake(fn () => ['summaries' => [['id' => $line->id, 'summary' => 'Delivered feature X.']]]);

        SummarizeReportLines::make()->handle($report);

        expect($line->fresh()->summary)->toBe('Delivered feature X.');
    });

    it('prompts the model chosen in the settings', function () {
        $settings = app(AiSettings::class);
        $settings->provider = AiProvider::Ollama;
        $settings->model = 'qwen3.5:4b';
        $settings->save();

        $report = ActivityReport::factory()->finalized()->create();
        $line = ActivityReportLine::factory()->create(['activity_report_id' => $report->id, 'description' => 'Fixed bug']);

        ReportSummarizer::fake(fn () => ['summaries' => [['id' => $line->id, 'summary' => 'Done.']]]);

        SummarizeReportLines::make()->handle($report);

        ReportSummarizer::assertPrompted(fn (AgentPrompt $prompt): bool => $prompt->model === 'qwen3.5:4b');
    });

    it('persists summaries for multiple lines in a single batch', function () {
        $report = ActivityReport::factory()->finalized()->create();
        $lineA = ActivityReportLine::factory()->create(['activity_report_id' => $report->id, 'description' => 'Feature A', 'date' => '2026-01-01']);
        $lineB = ActivityReportLine::factory()->create(['activity_report_id' => $report->id, 'description' => 'Feature B', 'date' => '2026-01-02']);

        ReportSummarizer::fake(fn () => [
            'summaries' => [
                ['id' => $lineA->id, 'summary' => 'Summary A.'],
                ['id' => $lineB->id, 'summary' => 'Summary B.'],
            ],
        ]);

        SummarizeReportLines::make()->handle($report);

        expect($lineA->fresh()->summary)->toBe('Summary A.')
            ->and($lineB->fresh()->summary)->toBe('Summary B.');
    });

    it('ignores summaries for line ids not belonging to the report', function () {
        $report = ActivityReport::factory()->finalized()->create();
        $line = ActivityReportLine::factory()->create(['activity_report_id' => $report->id, 'description' => 'Work done']);

        ReportSummarizer::fake(fn () => [
            'summaries' => [
                ['id' => $line->id, 'summary' => 'Valid summary.'],
                ['id' => 'fake-id-not-in-report', 'summary' => 'Should be ignored.'],
            ],
        ]);

        SummarizeReportLines::make()->handle($report);

        expect($line->fresh()->summary)->toBe('Valid summary.');
    });

    it('throws AiSummarizationException when the agent raises a RateLimitedException', function () {
        $report = ActivityReport::factory()->finalized()->create();
        ActivityReportLine::factory()->create(['activity_report_id' => $report->id, 'description' => 'Work done']);

        ReportSummarizer::fake(function () {
            throw RateLimitedException::forProvider('openai');
        });

        expect(fn () => SummarizeReportLines::make()->handle($report))
            ->toThrow(AiSummarizationException::class, 'API rate limit reached. Please try again later.');
    });

    it('throws AiSummarizationException when the agent raises a ProviderOverloadedException', function () {
        $report = ActivityReport::factory()->finalized()->create();
        ActivityReportLine::factory()->create(['activity_report_id' => $report->id, 'description' => 'Work done']);

        ReportSummarizer::fake(function () {
            throw new ProviderOverloadedException('AI provider [openai] is overloaded.');
        });

        expect(fn () => SummarizeReportLines::make()->handle($report))
            ->toThrow(AiSummarizationException::class, 'The AI provider is currently overloaded. Please try again later.');
    });

    it('throws AiSummarizationException with invalid key message on 401 AiException', function () {
        $report = ActivityReport::factory()->finalized()->create();
        ActivityReportLine::factory()->create(['activity_report_id' => $report->id, 'description' => 'Work done']);

        ReportSummarizer::fake(function () {
            throw new AiException('401 Unauthorized');
        });

        expect(fn () => SummarizeReportLines::make()->handle($report))
            ->toThrow(AiSummarizationException::class, 'Invalid API key. Please check your AI settings.');
    });

    it('sets the provider api key in runtime config before prompting the agent', function () {
        $settings = app(AiSettings::class);
        $settings->provider = AiProvider::Anthropic;
        $settings->api_key = 'sk-test-key';
        $settings->save();

        $report = ActivityReport::factory()->finalized()->create();
        $line = ActivityReportLine::factory()->create(['activity_report_id' => $report->id, 'description' => 'Work done']);

        ReportSummarizer::fake(fn () => ['summaries' => [['id' => $line->id, 'summary' => 'Done.']]]);

        SummarizeReportLines::make()->handle($report);

        expect(config('ai.providers.anthropic.key'))->toBe('sk-test-key');
    });

    it('throws AiSummarizationException with unexpected message on non-AI exception', function () {
        $report = ActivityReport::factory()->finalized()->create();
        ActivityReportLine::factory()->create(['activity_report_id' => $report->id, 'description' => 'Work done']);

        ReportSummarizer::fake(function () {
            throw new RuntimeException('Connection refused');
        });

        expect(fn () => SummarizeReportLines::make()->handle($report))
            ->toThrow(AiSummarizationException::class, 'An unexpected error occurred while summarizing with AI.');
    });

    it('waits and retries a rate limited batch, so that every line is summarized', function () {
        $report = ActivityReport::factory()->finalized()->create();
        ActivityReportLine::factory()->count(15)->create(['activity_report_id' => $report->id, 'description' => 'Work done']);

        $calls = 0;

        ReportSummarizer::fake(function (string $prompt) use (&$calls) {
            $calls++;

            if ($calls === 2) {
                throw RateLimitedException::forProvider('gemini');
            }

            return ['summaries' => summariesFor($prompt)];
        });

        SummarizeReportLines::make()->handle($report);

        expect($report->lines()->whereNull('summary')->count())->toBe(0)
            ->and($calls)->toBe(4);

        Sleep::assertSleptTimes(1);
    });

    it('asks again for the lines the model skipped', function () {
        $report = ActivityReport::factory()->finalized()->create();
        ActivityReportLine::factory()->count(3)->create(['activity_report_id' => $report->id, 'description' => 'Work done']);

        ReportSummarizer::fake(fn (string $prompt) => ['summaries' => array_slice(summariesFor($prompt), 0, 2)]);

        SummarizeReportLines::make()->handle($report);

        expect($report->lines()->whereNull('summary')->count())->toBe(0);
    });

    it('summarizes the other batches when one fails unexpectedly, then reports the failure', function () {
        $report = ActivityReport::factory()->finalized()->create();
        ActivityReportLine::factory()->count(15)->create(['activity_report_id' => $report->id, 'description' => 'Work done']);

        $calls = 0;

        ReportSummarizer::fake(function (string $prompt) use (&$calls) {
            $calls++;

            if ($calls === 1) {
                throw new RuntimeException('Malformed response');
            }

            return ['summaries' => summariesFor($prompt)];
        });

        expect(fn () => SummarizeReportLines::make()->handle($report))->toThrow(AiSummarizationException::class)
            ->and($report->lines()->whereNotNull('summary')->count())->toBe(8);
    });

    it('tells how many lines are left without a summary', function () {
        $report = ActivityReport::factory()->finalized()->create();
        ActivityReportLine::factory()->count(2)->create(['activity_report_id' => $report->id, 'description' => 'Work done']);

        ReportSummarizer::fake(fn () => ['summaries' => []]);

        expect(fn () => SummarizeReportLines::make()->handle($report))
            ->toThrow(AiSummarizationException::class, __('app.report.ai_incomplete', ['count' => 2]));
    });
});

/**
 * @return list<array{id: string, summary: string}>
 */
function summariesFor(string $prompt): array
{
    preg_match_all('/^ID: (\S+)/m', $prompt, $matches);

    return array_map(fn (string $id): array => ['id' => $id, 'summary' => 'Done.'], $matches[1]);
}
