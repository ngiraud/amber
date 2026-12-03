<?php

declare(strict_types=1);

namespace App\Exceptions\Concerns;

use App\Exceptions\ClaudeCodeException;
use Illuminate\Support\Str;
use Laravel\Ai\Exceptions\AiException;
use Laravel\Ai\Exceptions\InsufficientCreditsException;
use Laravel\Ai\Exceptions\InvalidApiKeyException;
use Laravel\Ai\Exceptions\ProviderConnectionException;
use Laravel\Ai\Exceptions\ProviderOverloadedException;
use Laravel\Ai\Exceptions\RateLimitedException;

trait DescribesAiFailures
{
    /**
     * Turn an AI SDK failure into a message that can be shown to the user.
     */
    protected static function describeAiFailure(AiException|InvalidApiKeyException $exception): string
    {
        $rawMessage = $exception->getMessage();

        return match (true) {
            $exception instanceof ClaudeCodeException => $rawMessage,
            $exception instanceof InvalidApiKeyException => 'Invalid API key. Please check your AI settings.',
            $exception instanceof InsufficientCreditsException => 'Your AI provider account has run out of credits or reached its quota.',
            $exception instanceof RateLimitedException => 'API rate limit reached. Please try again later.',
            $exception instanceof ProviderOverloadedException => 'The AI provider is currently overloaded. Please try again later.',
            $exception instanceof ProviderConnectionException => 'Unable to connect to the AI provider. Please check your settings.',
            Str::contains($rawMessage, ['401', 'unauthorized', 'invalid api key'], ignoreCase: true) => 'Invalid API key. Please check your AI settings.',
            Str::contains($rawMessage, '429') => 'API rate limit reached. Please try again later.',
            Str::contains($rawMessage, ['503', 'overload'], ignoreCase: true) => 'The AI provider is currently overloaded. Please try again later.',
            default => 'The AI provider returned an error. Please check your settings and try again.',
        };
    }
}
