<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use App\Enums\AiProvider;
use App\Enums\AvailableLocale;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAiSettingsRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'enabled' => ['required', 'boolean'],
            'provider' => ['required_if_accepted:enabled', 'nullable', Rule::enum(AiProvider::class)],
            'api_key' => [
                Rule::requiredIf(fn () => $this->enum('provider', AiProvider::class)?->requiresApiKey() ?? false),
                'nullable',
                'string',
                'max:500',
            ],
            'model' => ['nullable', 'string', 'max:100'],
            'summary_language' => ['required', 'nullable', 'string', Rule::enum(AvailableLocale::class)],
        ];
    }
}
