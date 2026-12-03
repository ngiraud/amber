<?php

declare(strict_types=1);

namespace App\Http\Requests\Session;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StartSessionRequest extends FormRequest
{
    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'project_id' => ['required', 'string', Rule::exists(Project::class, 'id')],
            'notes' => ['nullable', 'string'],
        ];
    }
}
