<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Support\Str;
use Laravel\Ai\Exceptions\AiException;
use Throwable;

/**
 * Its message is translated and can be shown to the user as is.
 */
class ClaudeCodeException extends AiException
{
    public static function notInstalled(): self
    {
        return new self(__('app.claude_code.not_installed'));
    }

    public static function notSignedIn(): self
    {
        return new self(__('app.claude_code.not_signed_in'));
    }

    public static function limitReached(): self
    {
        return new self(__('app.claude_code.limit_reached'));
    }

    public static function timedOut(Throwable $previous): self
    {
        return new self(__('app.claude_code.timed_out'), previous: $previous);
    }

    public static function failed(string $details = ''): self
    {
        return new self(mb_trim(__('app.claude_code.failed').' '.Str::limit(mb_trim($details), 200)));
    }
}
