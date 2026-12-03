<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\EnhanceEnum;
use Illuminate\Support\Str;
use Laravel\Ai\Ai;
use Laravel\Ai\Enums\Lab;
use Throwable;

enum AiProvider: string
{
    use EnhanceEnum;

    case Anthropic = Lab::Anthropic->value;
    case OpenAI = Lab::OpenAI->value;
    case Mistral = Lab::Mistral->value;
    case Ollama = Lab::Ollama->value;
    case Gemini = Lab::Gemini->value;
    case ClaudeCode = 'claude-code';

    public function label(): string
    {
        return match ($this) {
            self::Anthropic => 'Anthropic',
            self::OpenAI => 'OpenAI',
            self::Mistral => 'Mistral',
            self::Ollama => 'Ollama (local)',
            self::Gemini => 'Google Gemini',
            self::ClaudeCode => 'Claude Code (local)',
        };
    }

    public function model(): string
    {
        try {
            return Ai::textProvider($this->value)->cheapestTextModel();
        } catch (Throwable) {
            return '';
        }
    }

    public function requiresApiKey(): bool
    {
        return ! in_array($this, [self::Ollama, self::ClaudeCode], true);
    }

    public function toArray(): array
    {
        return [
            'value' => $this->value,
            'label' => Str::ucfirst($this->label()),
            'model' => $this->model(),
            'requiresApiKey' => $this->requiresApiKey(),
        ];
    }
}
