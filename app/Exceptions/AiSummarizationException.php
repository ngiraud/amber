<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Exceptions\Concerns\DescribesAiFailures;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Laravel\Ai\Exceptions\AiException;
use Laravel\Ai\Exceptions\InvalidApiKeyException;
use RuntimeException;
use Throwable;

class AiSummarizationException extends RuntimeException
{
    use DescribesAiFailures;

    public static function fromAiException(AiException|InvalidApiKeyException $e): self
    {
        return new self(self::describeAiFailure($e), previous: $e);
    }

    public static function fromUnexpected(Throwable $e): self
    {
        return new self('An unexpected error occurred while summarizing with AI.', previous: $e);
    }

    public static function incomplete(int $missingLines): self
    {
        return new self(__('app.report.ai_incomplete', ['count' => $missingLines]));
    }

    public function render(Request $request): RedirectResponse
    {
        Inertia::flash('error', $this->getMessage());

        return back();
    }
}
