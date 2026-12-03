<?php

declare(strict_types=1);

namespace App\Http\Requests\Session;

use App\Models\Session;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListSessionGapsRequest extends FormRequest
{
    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'except' => ['nullable', 'string', Rule::exists(Session::class, 'id')],
        ];
    }

    public function getDate(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->validated('date'));
    }

    public function getExceptedSession(): ?Session
    {
        return Session::find($this->validated('except'));
    }
}
