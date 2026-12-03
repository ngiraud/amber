<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Exceptions\Concerns\DescribesAiFailures;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Laravel\Ai\Exceptions\AiException;
use Laravel\Ai\Exceptions\InvalidApiKeyException;
use RuntimeException;
use Throwable;

class AiConnectionException extends RuntimeException
{
    use DescribesAiFailures;

    public static function fromAiException(AiException|InvalidApiKeyException $e): self
    {
        return new self(self::describeAiFailure($e), previous: $e);
    }

    public static function fromUnexpected(Throwable $e): self
    {
        return new self('Unable to connect to the AI provider. Please check your settings.', previous: $e);
    }

    public function render(Request $request): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['error' => $this->getMessage()], 422);
        }

        Inertia::flash('error', $this->getMessage());

        return back();
    }
}
