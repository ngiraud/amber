<?php

declare(strict_types=1);

namespace App\Http\Requests\Session;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSessionRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Submitted times are naive and expressed in the display timezone
        $now = now(config('app.display_timezone'))->format('Y-m-d H:i:s');

        return [
            'started_at' => ['sometimes', 'date', 'before_or_equal:'.$now],
            'ended_at' => ['sometimes', 'date', 'after:started_at', 'before_or_equal:'.$now],
            'description' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'started_at.before_or_equal' => __('app.session.in_future'),
            'ended_at.before_or_equal' => __('app.session.in_future'),
        ];
    }
}
