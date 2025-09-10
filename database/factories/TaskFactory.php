<?php

namespace Database\Factories;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Task>
 */
class TaskFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => 'Задача #'.fake()->numberBetween(),
            'description' => 'Здесь могло быть описание...',
            'status' => TaskStatus::PENDING,
            'priority' => TaskPriority::MEDIUM,
            'due_date' => now()->addWeek(),
        ];
    }
}
