<?php

declare(strict_types=1);

namespace App\Http\Requests\Session;

use App\Data\TimeRange;
use App\Models\Project;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSessionRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Submitted times are naive and expressed in the display timezone
        $now = now(config('app.display_timezone'))->format('Y-m-d H:i:s');

        return [
            'project_id' => ['required', 'string', Rule::exists(Project::class, 'id')],
            'started_at' => ['required', 'date', 'before_or_equal:'.$now],
            'ended_at' => ['required', 'date', 'after:started_at', 'before_or_equal:'.$now],
            'description' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ];
    }

    public function getTimeRange(): TimeRange
    {
        $timezone = config('app.display_timezone');

        return new TimeRange(
            CarbonImmutable::parse($this->validated('started_at'), $timezone)->utc(),
            CarbonImmutable::parse($this->validated('ended_at'), $timezone)->utc(),
        );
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
