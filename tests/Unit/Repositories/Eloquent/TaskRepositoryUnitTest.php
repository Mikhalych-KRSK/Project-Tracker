<?php

declare(strict_types=1);

namespace Tests\Unit\Repositories\Eloquent;

use App\Enums\ProjectStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Repositories\Eloquent\TaskRepository;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;
use Tests\Traits\HasTestRoles;

class TaskRepositoryUnitTest extends TestCase
{
    use HasTestRoles, RefreshDatabase;

    private TaskRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new TaskRepository;
        $this->setUpRoles();
    }

    private function createProject(User $creator): Project
    {
        return Project::create([
            'name' => 'Project for '.$creator->id,
            'description' => 'Test project',
            'status' => ProjectStatus::ACTIVE,
            'created_by' => $creator->id,
        ]);
    }

    private function createTask(
        User $creator,
        Project $project,
        User $assignee,
        TaskPriority $priority = TaskPriority::MEDIUM,
        ?Carbon $dueDate = null
    ): Task {
        return Task::create([
            'title' => 'Task for '.$assignee->id,
            'description' => 'Test task',
            'status' => TaskStatus::PENDING,
            'priority' => $priority,
            'project_id' => $project->id,
            'assigned_to' => $assignee->id,
            'created_by' => $creator->id,
            'due_date' => $dueDate ?? now()->addDays(3),
        ]);
    }

    public function test_can_paginate_tasks_with_filters_and_sort(): void
    {
        $creator = $this->createUserWithRole($this->managerRole);
        $assignee = $this->createUserWithRole($this->userRole);
        $project = $this->createProject($creator);

        for ($i = 0; $i < 15; $i++) {
            $this->createTask($creator, $project, $assignee);
        }

        $paginated = $this->repository->paginate(5, ['status' => TaskStatus::PENDING->value], ['created_at' => 'desc']);

        $this->assertInstanceOf(LengthAwarePaginator::class, $paginated);
        $this->assertCount(5, $paginated->items());
        $this->assertEquals(15, $paginated->total());
    }

    public function test_can_filter_tasks_by_priority(): void
    {
        $creator = $this->createUserWithRole($this->managerRole);
        $assignee = $this->createUserWithRole($this->userRole);
        $project = $this->createProject($creator);

        $this->createTask($creator, $project, $assignee, TaskPriority::HIGH);
        $this->createTask($creator, $project, $assignee, TaskPriority::MEDIUM);

        $paginated = $this->repository->paginate(15, ['priority' => TaskPriority::HIGH->value]);

        $this->assertCount(1, $paginated->items());
        $this->assertEquals('high', $paginated->items()[0]->priority->value);
    }

    public function test_can_filter_tasks_by_project_and_assignee(): void
    {
        $creator = $this->createUserWithRole($this->managerRole);
        $assignee1 = $this->createUserWithRole($this->userRole);
        $assignee2 = $this->createUserWithRole($this->userRole);

        $project1 = $this->createProject($creator);
        $project2 = $this->createProject($creator);

        $task1 = $this->createTask($creator, $project1, $assignee1);
        $task2 = $this->createTask($creator, $project2, $assignee2);

        $paginated = $this->repository->paginate(15, [
            'project_id' => $project1->id,
            'assigned_to' => $assignee1->id,
        ]);

        $this->assertCount(1, $paginated->items());
        $this->assertEquals($task1->id, $paginated->items()[0]->id);
    }

    public function test_can_sort_tasks_by_due_date_desc(): void
    {
        $creator = $this->createUserWithRole($this->managerRole);
        $assignee = $this->createUserWithRole($this->userRole);
        $project = $this->createProject($creator);

        $task1 = $this->createTask($creator, $project, $assignee, TaskPriority::MEDIUM, now()->addDays(1));
        $task2 = $this->createTask($creator, $project, $assignee, TaskPriority::MEDIUM, now()->addDays(3));

        $paginated = $this->repository->paginate(15, [], ['due_date' => 'desc']);

        $this->assertEquals($task2->id, $paginated->items()[0]->id);
        $this->assertEquals($task1->id, $paginated->items()[1]->id);
    }

    public function test_handles_empty_filters_and_default_sort(): void
    {
        $creator = $this->createUserWithRole($this->managerRole);
        $assignee = $this->createUserWithRole($this->userRole);
        $project = $this->createProject($creator);

        $task1 = $this->createTask($creator, $project, $assignee, TaskPriority::MEDIUM);
        $task1->created_at = now()->subHour();
        $task1->save();

        $task2 = $this->createTask($creator, $project, $assignee, TaskPriority::HIGH);
        $task2->created_at = now();
        $task2->save();

        $paginated = $this->repository->paginate(15, [], []);

        $this->assertCount(2, $paginated->items());
        $this->assertEquals($task1->id, $paginated->items()[1]->id);
        $this->assertEquals($task2->id, $paginated->items()[0]->id);
        $this->assertTrue($paginated->items()[0]->created_at->gt($paginated->items()[1]->created_at));
    }

    public function test_can_find_task_by_id(): void
    {
        $creator = $this->createUserWithRole($this->managerRole);
        $assignee = $this->createUserWithRole($this->userRole);
        $project = $this->createProject($creator);

        $task = $this->createTask($creator, $project, $assignee);

        $found = $this->repository->find($task->id);

        $this->assertEquals($task->id, $found->id);
    }

    public function test_can_create_task(): void
    {
        $creator = $this->createUserWithRole($this->managerRole);
        $assignee = $this->createUserWithRole($this->userRole);
        $project = $this->createProject($creator);

        $task = $this->repository->create([
            'title' => 'New Task',
            'description' => 'Task desc',
            'status' => TaskStatus::PENDING,
            'priority' => TaskPriority::MEDIUM,
            'project_id' => $project->id,
            'assigned_to' => $assignee->id,
            'created_by' => $creator->id,
            'due_date' => now()->addDays(2),
        ]);

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => 'New Task']);
    }

    public function test_can_update_task(): void
    {
        $creator = $this->createUserWithRole($this->managerRole);
        $assignee = $this->createUserWithRole($this->userRole);
        $project = $this->createProject($creator);
        $task = $this->createTask($creator, $project, $assignee);

        $updated = $this->repository->update($task->id, ['title' => 'Updated Task']);
        $this->assertTrue($updated);
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => 'Updated Task']);
    }

    public function test_can_delete_task(): void
    {
        $creator = $this->createUserWithRole($this->managerRole);
        $assignee = $this->createUserWithRole($this->userRole);
        $project = $this->createProject($creator);
        $task = $this->createTask($creator, $project, $assignee);

        $deleted = $this->repository->delete($task->id);
        $this->assertTrue($deleted);
        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_can_count_tasks(): void
    {
        $creator = $this->createUserWithRole($this->managerRole);
        $assignee = $this->createUserWithRole($this->userRole);
        $project = $this->createProject($creator);

        $this->createTask($creator, $project, $assignee);
        $this->createTask($creator, $project, $assignee);
        $this->createTask($creator, $project, $assignee);

        $result = $this->repository->count();

        $this->assertEquals(3, $result);
    }

    public function test_can_get_overdue_tasks(): void
    {
        $creator = $this->createUserWithRole($this->managerRole);
        $assignee = $this->createUserWithRole($this->userRole);
        $project = $this->createProject($creator);

        $this->createTask($creator, $project, $assignee, TaskPriority::MEDIUM, now()->subYear());
        $this->createTask($creator, $project, $assignee, TaskPriority::MEDIUM, now()->subYear());
        $this->createTask($creator, $project, $assignee);

        $result = $this->repository->getOverdueTasks();

        $this->assertEquals(2, $result->count());
    }
}
