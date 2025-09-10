<?php

declare(strict_types=1);

namespace Tests\Unit\Repositories\Eloquent;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Repositories\Eloquent\UserRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\HasTestRoles;

class UserRepositoryUnitTest extends TestCase
{
    use HasTestRoles, RefreshDatabase;

    private UserRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new UserRepository;
        $this->setUpRoles();
    }

    public function test_can_paginate_users(): void
    {
        $this->createUserWithRole($this->adminRole);
        $this->createUserWithRole($this->managerRole);
        User::factory()->count(5)->create([
            'role_id' => $this->userRole->id,
        ]);

        $perPage = 3;
        $paginated = $this->repository->paginate($perPage);

        $this->assertCount($perPage, $paginated->items());
        $this->assertEquals(7, $paginated->total());
    }

    public function test_can_find_user_by_id(): void
    {
        $user = $this->createUserWithRole($this->userRole);

        $found = $this->repository->find($user->id);

        $this->assertInstanceOf(User::class, $found);
        $this->assertEquals($user->id, $found->id);
    }

    public function test_returns_null_if_user_not_found(): void
    {
        $user = $this->createUserWithRole($this->userRole);

        $found = $this->repository->find($user->id);

        $this->assertEquals($user->id, $found->id);
    }

    public function test_can_update_user(): void
    {
        $user = $this->createUserWithRole($this->userRole);

        $updated = $this->repository->update($user->id, ['first_name' => 'New Name']);

        $this->assertTrue($updated);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'first_name' => 'New Name',
        ]);
    }

    public function test_returns_false_when_updating_non_existing_user(): void
    {
        $updated = $this->repository->update(9999, ['name' => 'Test']);
        $this->assertFalse($updated);
    }

    public function test_can_get_top_five_by_created_tasks(): void
    {
        $manager1 = $this->createUserWithRole($this->managerRole); // 10 tasks
        $manager2 = $this->createUserWithRole($this->managerRole); // 5 tasks
        $manager3 = $this->createUserWithRole($this->managerRole); // 3 tasks
        $manager4 = $this->createUserWithRole($this->managerRole); // 1 task
        $manager5 = $this->createUserWithRole($this->managerRole); // 11 tasks
        $manager6 = $this->createUserWithRole($this->managerRole); // 15 tasks

        $user = $this->createUserWithRole($this->userRole);

        $activeProject1 = Project::factory()->count(1)->create([
            'status' => ProjectStatus::ACTIVE,
            'created_by' => $manager1->id,
        ])->first();

        Task::factory()->count(10)->create([
            'project_id' => $activeProject1->id,
            'assigned_to' => $user->id,
            'created_by' => $manager1->id,
        ]);

        $activeProject2 = Project::factory()->count(1)->create([
            'status' => ProjectStatus::ACTIVE,
            'created_by' => $manager2->id,
        ])->first();

        Task::factory()->count(5)->create([
            'project_id' => $activeProject2->id,
            'assigned_to' => $user->id,
            'created_by' => $manager2->id,
        ]);

        $activeProject3 = Project::factory()->count(1)->create([
            'status' => ProjectStatus::ACTIVE,
            'created_by' => $manager3->id,
        ])->first();

        Task::factory()->count(3)->create([
            'project_id' => $activeProject3->id,
            'assigned_to' => $user->id,
            'created_by' => $manager3->id,
        ]);

        $activeProject4 = Project::factory()->count(1)->create([
            'status' => ProjectStatus::ACTIVE,
            'created_by' => $manager4->id,
        ])->first();

        Task::factory()->count(1)->create([
            'project_id' => $activeProject4->id,
            'assigned_to' => $user->id,
            'created_by' => $manager4->id,
        ]);

        $activeProject5 = Project::factory()->count(1)->create([
            'status' => ProjectStatus::ACTIVE,
            'created_by' => $manager5->id,
        ])->first();

        Task::factory()->count(11)->create([
            'project_id' => $activeProject5->id,
            'assigned_to' => $user->id,
            'created_by' => $manager5->id,
        ]);

        $activeProject6 = Project::factory()->count(1)->create([
            'status' => ProjectStatus::ACTIVE,
            'created_by' => $manager6->id,
        ])->first();

        Task::factory()->count(15)->create([
            'project_id' => $activeProject6->id,
            'assigned_to' => $user->id,
            'created_by' => $manager6->id,
        ]);

        $topFive = $this->repository->getTopFiveByCreatedTasks();

        $this->assertCount(5, $topFive);

        $this->assertSame($topFive->get(0)->id, $manager6->id);
        $this->assertSame($topFive->get(1)->id, $manager5->id);
        $this->assertSame($topFive->get(2)->id, $manager1->id);
        $this->assertSame($topFive->get(3)->id, $manager2->id);
        $this->assertSame($topFive->get(4)->id, $manager3->id);
    }
}
