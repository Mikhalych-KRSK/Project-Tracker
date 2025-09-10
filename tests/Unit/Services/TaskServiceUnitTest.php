<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Jobs\SendTaskAssignedEmail;
use App\Jobs\SendTaskStatusChangedEmail;
use App\Models\Project;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use App\Repositories\Contracts\TaskRepositoryInterface;
use App\Services\Cache\StatisticsCacheService;
use App\Services\TaskService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class TaskServiceUnitTest extends TestCase
{
    use RefreshDatabase;

    private TaskService $service;

    private $mockRepo;

    private $cacheMockService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mockRepo = $this->createMock(TaskRepositoryInterface::class);
        $this->cacheMockService = $this->createMock(StatisticsCacheService::class);
        $this->service = new TaskService($this->mockRepo, $this->cacheMockService);
    }

    private function createRole(string $slug, string $name): Role
    {
        return Role::create([
            'slug' => $slug,
            'name' => $name,
            'permissions' => json_encode([]),
            'is_active' => true,
        ]);
    }

    private function createUserWithRole(string $slug, string $name): User
    {
        $role = $this->createRole($slug, $name);

        return User::factory()->create([
            'role_id' => $role->id,
        ]);
    }

    private function createProject(User $creator): Project
    {
        return Project::create([
            'name' => 'Project for '.$creator->id,
            'description' => 'Test project',
            'status' => 'active',
            'created_by' => $creator->id,
        ]);
    }

    private function createTask(User $creator, Project $project, User $assignee, TaskStatus $status = TaskStatus::PENDING): Task
    {
        return Task::create([
            'title' => 'Task for '.$assignee->id,
            'description' => 'Test task',
            'status' => $status,
            'priority' => TaskPriority::MEDIUM,
            'project_id' => $project->id,
            'assigned_to' => $assignee->id,
            'created_by' => $creator->id,
            'due_date' => now()->addDays(3),
        ]);
    }

    public function test_can_paginate_tasks_with_filters_and_sort(): void
    {
        $creator = $this->createUserWithRole('manager', 'Manager');
        $assignee = $this->createUserWithRole('user', 'User');
        $project = $this->createProject($creator);

        for ($i = 0; $i < 15; $i++) {
            $this->createTask($creator, $project, $assignee);
        }

        $paginated = new LengthAwarePaginator(
            Task::all()->take(5),
            15,
            5,
            1
        );

        $this->mockRepo->expects($this->once())
            ->method('paginate')
            ->with(5, ['status' => 'pending'], ['created_at' => 'desc'])
            ->willReturn($paginated);

        $result = $this->service->getAll(5, ['status' => 'pending'], ['created_at' => 'desc']);

        $this->assertSame($paginated, $result);
    }

    public function test_can_get_task_by_id(): void
    {
        $task = new Task(['title' => 'Test Task']);

        $this->mockRepo->expects($this->once())
            ->method('findOrFail')
            ->with(1)
            ->willReturn($task);

        $result = $this->service->getById(1);

        $this->assertSame($task, $result);
    }

    public function test_dispatches_task_assigned_email_on_create(): void
    {
        $creator = $this->createUserWithRole('manager', 'Manager');
        $assignee = $this->createUserWithRole('user', 'User');
        $project = $this->createProject($creator);

        $data = [
            'title' => 'New Task',
            'description' => 'Desc',
            'status' => TaskStatus::PENDING,
            'priority' => TaskPriority::MEDIUM,
            'project_id' => $project->id,
            'assigned_to' => $assignee->id,
            'created_by' => $creator->id,
            'due_date' => now()->addDays(3),
        ];

        $task = new Task($data);

        $this->mockRepo->expects($this->once())
            ->method('create')
            ->with($data)
            ->willReturn($task);

        Bus::fake();

        $this->service->create($data);

        Bus::assertDispatched(SendTaskAssignedEmail::class, function ($job) use ($task) {
            return $job->task->id === $task->id;
        });
    }

    public function test_dispatches_task_status_changed_email_on_update(): void
    {
        $creator = $this->createUserWithRole('manager', 'Manager');
        $assignee = $this->createUserWithRole('user', 'User');
        $project = $this->createProject($creator);
        $task = $this->createTask($creator, $project, $assignee, TaskStatus::PENDING);

        $data = ['status' => TaskStatus::COMPLETED];

        Bus::fake();

        $this->mockRepo->expects($this->once())
            ->method('update')
            ->with($task->id, $data)
            ->willReturn(true);

        $this->mockRepo->expects($this->any())
            ->method('find')
            ->with($task->id)
            ->willReturn($task);

        $this->service->update($task->id, $data);

        Bus::assertDispatched(SendTaskStatusChangedEmail::class, function ($job) use ($task) {
            return $job->task->id === $task->id;
        });
    }

    public function test_can_delete_task(): void
    {
        $this->mockRepo->expects($this->once())
            ->method('delete')
            ->with(1)
            ->willReturn(true);

        $result = $this->service->delete(1);

        $this->assertTrue($result);
    }
}
