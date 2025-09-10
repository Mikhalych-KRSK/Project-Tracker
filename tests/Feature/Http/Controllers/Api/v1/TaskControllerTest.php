<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Api\v1;

use App\Enums\ProjectStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Http\Resources\ApiResponse;
use App\Http\Resources\TaskResource;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Response;
use Tests\TestCase;
use Tests\Traits\HasTestRoles;

class TaskControllerTest extends TestCase
{
    use HasTestRoles, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpRoles();
    }

    public function test_can_admin_get_paginated_tasks(): void
    {
        $admin = $this->createUserWithRole($this->adminRole);
        $user = $this->createUserWithRole($this->userRole);

        $activeProject = Project::factory()->count(1)->create([
            'status' => ProjectStatus::ACTIVE,
            'created_by' => $admin->id,
        ])->first();

        Task::factory()->count(10)->create([
            'project_id' => $activeProject->id,
            'assigned_to' => $user->id,
            'created_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)
            ->getJson('/api/v1/tasks');

        $tasks = Task::paginate(15);

        $expected = (new ApiResponse(
            TaskResource::collection($tasks),
            'Задачи получены',
            Response::HTTP_OK
        ))
            ->response()
            ->getData(true);

        $this->assertSame($response->json(), $expected);
    }

    public function test_can_manager_get_paginated_tasks(): void
    {
        $manager = $this->createUserWithRole($this->managerRole);
        $user = $this->createUserWithRole($this->userRole);

        $activeProject = Project::factory()->count(1)->create([
            'status' => ProjectStatus::ACTIVE,
            'created_by' => $manager->id,
        ])->first();

        Task::factory()->count(10)->create([
            'project_id' => $activeProject->id,
            'assigned_to' => $user->id,
            'created_by' => $manager->id,
        ]);

        $response = $this->actingAs($manager)
            ->getJson('/api/v1/tasks');

        $tasks = Task::paginate(15);

        $expected = (new ApiResponse(
            TaskResource::collection($tasks),
            'Задачи получены',
            Response::HTTP_OK
        ))
            ->response()
            ->getData(true);

        $this->assertSame($response->json(), $expected);
    }

    public function test_user_can_get_assigned_paginated_tasks(): void
    {
        $manager = $this->createUserWithRole($this->managerRole);
        $user = $this->createUserWithRole($this->userRole);
        $otherUser = $this->createUserWithRole($this->userRole);

        $activeProject = Project::factory()->count(1)->create([
            'status' => ProjectStatus::ACTIVE,
            'created_by' => $manager->id,
        ])->first();

        Task::factory()->count(5)->create([
            'project_id' => $activeProject->id,
            'assigned_to' => $user->id,
            'created_by' => $manager->id,
        ]);

        Task::factory()->count(5)->create([
            'project_id' => $activeProject->id,
            'assigned_to' => $otherUser->id,
            'created_by' => $manager->id,
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/v1/tasks');

        $tasks = Task::where('assigned_to', $user->id)->paginate(15);

        $expected = (new ApiResponse(
            TaskResource::collection($tasks),
            'Задачи получены',
            Response::HTTP_OK
        ))
            ->response()
            ->getData(true);

        $this->assertSame($response->json(), $expected);
    }

    public function test_requires_authentication(): void
    {
        $this->getJson('/api/v1/tasks')
            ->assertStatus(Response::HTTP_UNAUTHORIZED);
    }

    public function test_admin_can_create_task(): void
    {
        $admin = $this->createUserWithRole($this->adminRole);
        $user = $this->createUserWithRole($this->userRole);

        $activeProject = Project::factory()->count(1)->create([
            'status' => ProjectStatus::ACTIVE,
            'created_by' => $admin->id,
        ])->first();

        $payload = [
            'title' => 'Test task',
            'description' => 'Test task description',
            'status' => TaskStatus::PENDING,
            'priority' => TaskPriority::MEDIUM,
            'project_id' => $activeProject->id,
            'assigned_to' => $user->id,
        ];

        $response = $this->actingAs($admin)
            ->postJson('/api/v1/tasks', $payload);

        $response->assertStatus(Response::HTTP_CREATED);

        $task = Task::firstOrFail();

        $expected = (new ApiResponse(
            TaskResource::make($task),
            'Задача создана',
            Response::HTTP_CREATED
        ))
            ->response()
            ->getData(true);

        $this->assertSame($response->json(), $expected);
    }

    public function test_manager_can_create_task(): void
    {
        $manager = $this->createUserWithRole($this->managerRole);
        $user = $this->createUserWithRole($this->userRole);

        $activeProject = Project::factory()->count(1)->create([
            'status' => ProjectStatus::ACTIVE,
            'created_by' => $manager->id,
        ])->first();

        $payload = [
            'title' => 'Test task',
            'description' => 'Test task description',
            'status' => TaskStatus::PENDING,
            'priority' => TaskPriority::MEDIUM,
            'project_id' => $activeProject->id,
            'assigned_to' => $user->id,
        ];

        $response = $this->actingAs($manager)
            ->postJson('/api/v1/tasks', $payload);

        $response->assertStatus(Response::HTTP_CREATED);

        $task = Task::firstOrFail();

        $expected = (new ApiResponse(
            TaskResource::make($task),
            'Задача создана',
            Response::HTTP_CREATED
        ))
            ->response()
            ->getData(true);

        $this->assertSame($response->json(), $expected);
    }

    public function test_user_cannot_create_task(): void
    {
        $manager = $this->createUserWithRole($this->managerRole);
        $user = $this->createUserWithRole($this->userRole);

        $activeProject = Project::factory()->count(1)->create([
            'status' => ProjectStatus::ACTIVE,
            'created_by' => $manager->id,
        ])->first();

        $payload = [
            'title' => 'Test task',
            'description' => 'Test task description',
            'status' => TaskStatus::PENDING,
            'priority' => TaskPriority::MEDIUM,
            'project_id' => $activeProject->id,
            'assigned_to' => $user->id,
            'due_date' => now()->addWeek(),
        ];

        $response = $this->actingAs($user)
            ->postJson('/api/v1/tasks', $payload);

        $response->assertStatus(Response::HTTP_FORBIDDEN);

        $this->assertDatabaseEmpty('tasks');
    }

    public function test_admin_can_update_any_task(): void
    {
        $admin = $this->createUserWithRole($this->adminRole);
        $manager = $this->createUserWithRole($this->managerRole);
        $user = $this->createUserWithRole($this->userRole);

        $activeProject = Project::factory()->count(1)->create([
            'status' => ProjectStatus::ACTIVE,
            'created_by' => $manager->id,
        ])->first();

        $task = Task::factory()->count(1)->create([
            'project_id' => $activeProject->id,
            'assigned_to' => $user->id,
            'created_by' => $manager->id,
        ])->first();

        $updateData = [
            'title' => 'Updated',
        ];

        $this->actingAs($admin)
            ->putJson("/api/v1/tasks/{$task->id}", $updateData)
            ->assertStatus(Response::HTTP_NO_CONTENT);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Updated',
        ]);
    }

    public function test_manager_can_update_own_task(): void
    {
        $manager = $this->createUserWithRole($this->managerRole);
        $user = $this->createUserWithRole($this->userRole);

        $activeProject = Project::factory()->count(1)->create([
            'status' => ProjectStatus::ACTIVE,
            'created_by' => $manager->id,
        ])->first();

        $task = Task::factory()->count(1)->create([
            'project_id' => $activeProject->id,
            'assigned_to' => $user->id,
            'created_by' => $manager->id,
        ])->first();

        $updateData = [
            'title' => 'Updated',
        ];

        $this->actingAs($manager)
            ->putJson("/api/v1/tasks/{$task->id}", $updateData)
            ->assertStatus(Response::HTTP_NO_CONTENT);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Updated',
        ]);
    }

    public function test_manager_cannot_update_other_task(): void
    {
        $manager = $this->createUserWithRole($this->managerRole);
        $otherManager = $this->createUserWithRole($this->managerRole);
        $user = $this->createUserWithRole($this->userRole);

        $activeProject = Project::factory()->count(1)->create([
            'status' => ProjectStatus::ACTIVE,
            'created_by' => $otherManager->id,
        ])->first();

        $task = Task::factory()->count(1)->create([
            'project_id' => $activeProject->id,
            'assigned_to' => $user->id,
            'created_by' => $otherManager->id,
        ])->first();

        $updateData = [
            'title' => 'Updated',
        ];

        $this->actingAs($manager)
            ->putJson("/api/v1/tasks/{$task->id}", $updateData)
            ->assertStatus(Response::HTTP_FORBIDDEN);

        $this->assertDatabaseMissing('tasks', [
            'id' => $task->id,
            'title' => 'Updated',
        ]);
    }

    public function test_returns_single_task(): void
    {
        $admin = $this->createUserWithRole($this->adminRole);
        $user = $this->createUserWithRole($this->userRole);

        $activeProject = Project::factory()->count(1)->create([
            'status' => ProjectStatus::ACTIVE,
            'created_by' => $admin->id,
        ])->first();

        $task = Task::factory()->count(1)->create([
            'project_id' => $activeProject->id,
            'assigned_to' => $user->id,
            'created_by' => $admin->id,
        ])->first();

        $response = $this->actingAs($admin)
            ->getJson("/api/v1/tasks/{$task->id}");

        $response->assertStatus(Response::HTTP_OK);

        $task = Task::firstOrFail();

        $expected = (new ApiResponse(
            TaskResource::make($task),
            'Задача получена',
            Response::HTTP_OK
        ))
            ->response()
            ->getData(true);

        $this->assertSame($response->json(), $expected);
    }

    public function test_returns_404_for_nonexistent_task(): void
    {
        $admin = $this->createUserWithRole($this->adminRole);

        $this->actingAs($admin)
            ->getJson('/api/v1/tasks/9999')
            ->assertStatus(Response::HTTP_NOT_FOUND);
    }

    public function test_admin_can_delete_any_task(): void
    {
        $admin = $this->createUserWithRole($this->adminRole);
        $user = $this->createUserWithRole($this->userRole);

        $activeProject = Project::factory()->count(1)->create([
            'status' => ProjectStatus::ACTIVE,
            'created_by' => $admin->id,
        ])->first();

        $task = Task::factory()->count(1)->create([
            'project_id' => $activeProject->id,
            'assigned_to' => $user->id,
            'created_by' => $admin->id,
        ])->first();

        $this->actingAs($admin)
            ->delete("/api/v1/tasks/{$task->id}")
            ->assertStatus(Response::HTTP_NO_CONTENT);

        $this->assertDatabaseEmpty('tasks');
    }

    public function test_manager_can_delete_own_task(): void
    {
        $manager = $this->createUserWithRole($this->managerRole);
        $user = $this->createUserWithRole($this->userRole);

        $activeProject = Project::factory()->count(1)->create([
            'status' => ProjectStatus::ACTIVE,
            'created_by' => $manager->id,
        ])->first();

        $task = Task::factory()->count(1)->create([
            'project_id' => $activeProject->id,
            'assigned_to' => $user->id,
            'created_by' => $manager->id,
        ])->first();

        $this->actingAs($manager)
            ->delete("/api/v1/tasks/{$task->id}")
            ->assertStatus(Response::HTTP_NO_CONTENT);

        $this->assertDatabaseEmpty('tasks');
    }

    public function test_manager_cannot_delete_other_task(): void
    {
        $manager = $this->createUserWithRole($this->managerRole);
        $otherManager = $this->createUserWithRole($this->managerRole);
        $user = $this->createUserWithRole($this->userRole);

        $activeProject = Project::factory()->count(1)->create([
            'status' => ProjectStatus::ACTIVE,
            'created_by' => $manager->id,
        ])->first();

        $task = Task::factory()->count(1)->create([
            'project_id' => $activeProject->id,
            'assigned_to' => $user->id,
            'created_by' => $manager->id,
        ])->first();

        $this->actingAs($otherManager)
            ->delete("/api/v1/tasks/{$task->id}")
            ->assertStatus(Response::HTTP_FORBIDDEN);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
        ]);
    }
}
