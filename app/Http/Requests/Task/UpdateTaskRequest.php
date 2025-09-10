<?php

namespace App\Http\Requests\Task;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => 'sometimes|string|max:255',
            'description' => 'sometimes|string|max:2000',
            'status' => 'sometimes|in:'.implode(',', array_column(TaskStatus::cases(), 'value')),
            'priority' => 'sometimes|in:'.implode(',', array_column(TaskPriority::cases(), 'value')),
            'project_id' => 'sometimes|exists:projects,id',
            'assigned_to' => 'sometimes|exists:users,id',
            'due_date' => 'nullable|date',
        ];
    }

    public function messages(): array
    {
        return [
            'title.string' => 'Заголовок должен быть строкой',
            'title.max' => 'Заголовок не должен превышать 255 символов',

            'description.string' => 'Описание должно быть строкой',
            'description.max' => 'Описание не должно превышать 2000 символов',

            'status.in' => 'Статус задачи должен быть одним из: '.implode(', ', array_column(TaskStatus::cases(), 'value')),

            'priority.in' => 'Приоритет задачи должен быть одним из: '.implode(', ', array_column(TaskPriority::cases(), 'value')),

            'project_id.exists' => 'Проект не найден',
            'assigned_to.exists' => 'Пользователь не найден',

            'due_date.date' => 'Дедлайн должен быть корректной датой',
        ];
    }
}
