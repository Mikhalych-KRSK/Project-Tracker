<?php

namespace App\Http\Requests\Task;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use Illuminate\Foundation\Http\FormRequest;

class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'status' => 'required|in:'.implode(',', array_column(TaskStatus::cases(), 'value')),
            'priority' => 'required|in:'.implode(',', array_column(TaskPriority::cases(), 'value')),
            'project_id' => 'required|exists:projects,id',
            'assigned_to' => 'required|exists:users,id',
            'due_date' => 'nullable|date',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Заголовок задачи обязателен',
            'title.string' => 'Заголовок должен быть строкой',
            'title.max' => 'Заголовок не должен превышать 255 символов',

            'description.string' => 'Описание должно быть строкой',
            'description.max' => 'Описание не должно превышать 2000 символов',

            'status.required' => 'Статус задачи обязателен',
            'status.in' => 'Статус задачи должен быть одним из: '.implode(', ', array_column(TaskStatus::cases(), 'value')),

            'priority.required' => 'Приоритет обязателен',
            'priority.in' => 'Приоритет задачи должен быть одним из: '.implode(', ', array_column(TaskPriority::cases(), 'value')),

            'project_id.required' => 'Проект обязателен',
            'project_id.exists' => 'Проект не найден',

            'assigned_to.required' => 'Исполнитель обязателен',
            'assigned_to.exists' => 'Пользователь не найден',

            'due_date.date' => 'Дедлайн должен быть корректной датой',
        ];
    }
}
