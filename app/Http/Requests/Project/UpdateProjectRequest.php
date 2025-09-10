<?php

declare(strict_types=1);

namespace App\Http\Requests\Project;

use App\Enums\ProjectStatus;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'sometimes|string|max:255',
            'description' => 'sometimes|string|max:5000',
            'status' => 'sometimes|in:'.implode(',', array_column(ProjectStatus::cases(), 'value')),
        ];
    }

    public function messages(): array
    {
        return [
            'name.string' => 'Название проекта должно быть строкой',
            'name.max' => 'Название проекта не должно превышать 255 символов',

            'description.string' => 'Описание проекта должно быть строкой',
            'description.max' => 'Описание проекта не должно превышать 5000 символов',

            'status.in' => 'Статус проекта должен быть одним из: '.implode(', ', array_column(ProjectStatus::cases(), 'value')),
        ];
    }
}
