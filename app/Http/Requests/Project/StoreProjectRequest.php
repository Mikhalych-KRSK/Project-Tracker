<?php

declare(strict_types=1);

namespace App\Http\Requests\Project;

use App\Enums\ProjectStatus;
use Illuminate\Foundation\Http\FormRequest;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'description' => 'required|string|max:5000',
            'status' => 'required|in:'.implode(',', array_column(ProjectStatus::cases(), 'value')),
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Название проекта обязательно',
            'name.string' => 'Название проекта должно быть строкой',
            'name.max' => 'Название проекта не должно превышать 255 символов',

            'description.required' => 'Описание проекта обязательно',
            'description.string' => 'Описание проекта должно быть строкой',
            'description.max' => 'Описание проекта не должно превышать 5000 символов',

            'status.required' => 'Статус проекта обязателен',
            'status.in' => 'Статус проекта должен быть одним из: '.implode(', ', array_column(ProjectStatus::cases(), 'value')),
        ];
    }
}
