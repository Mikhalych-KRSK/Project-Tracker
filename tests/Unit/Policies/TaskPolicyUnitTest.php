<?php

declare(strict_types=1);

namespace Tests\Unit\Policies;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Policies\TaskPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\HasTestRoles;

class TaskPolicyUnitTest extends TestCase
{
    use HasTestRoles, RefreshDatabase;

    private TaskPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new TaskPolicy;
        $this->setUpRoles();
    }

    private function createProject(User $creator, string $name = 'Test Project'): Project
    {
        return Project::create([
            'name' => $name,
            'description' => 'Описание проекта',
            'status' => 'active',
            'created_by' => $creator->id,
        ]);
    }

    private function createTask(User $creator, Project $project, ?User $assignee = null, string $title = 'Test Task'): Task
    {
        return Task::create([
            'title' => $title,
            'description' => 'Описание задачи',
            'status' => TaskStatus::PENDING,
            'priority' => TaskPriority::MEDIUM,
            'project_id' => $project->id,
            'assigned_to' => $assignee?->id,
            'created_by' => $creator->id,
            'due_date' => now()->addDays(7),
        ]);
    }

    public function test_admin_and_manager_can_view_task_list(): void
    {
        $admin = $this->createUserWithRole($this->adminRole);
        $manager = $this->createUserWithRole($this->managerRole);
        $user = $this->createUserWithRole($this->userRole);

        $this->assertTrue($this->policy->viewAny($admin));
        $this->assertTrue($this->policy->viewAny($manager));
        $this->assertTrue($this->policy->viewAny($user));
    }

    public function test_only_admin_manager_can_create_task(): void
    {
        $admin = $this->createUserWithRole($this->adminRole);
        $manager = $this->createUserWithRole($this->managerRole);
        $user = $this->createUserWithRole($this->userRole);

        $this->assertTrue($this->policy->create($admin));
        $this->assertTrue($this->policy->create($manager));
        $this->assertFalse($this->policy->create($user));
    }

    public function test_user_can_view_only_assigned_task(): void
    {
        $user = $this->createUserWithRole($this->userRole);
        $other = $this->createUserWithRole($this->userRole);
        $creator = $this->createUserWithRole($this->managerRole);

        $project = $this->createProject($creator);

        $assignedTask = $this->createTask($creator, $project, $user);
        $unassignedTask = $this->createTask($creator, $project, $other);

        $this->assertTrue($this->policy->view($user, $assignedTask));
        $this->assertFalse($this->policy->view($user, $unassignedTask));
    }

    public function test_only_admin_or_creator_or_assigned_user_can_update_task(): void
    {
        $admin = $this->createUserWithRole($this->adminRole);
        $creator = $this->createUserWithRole($this->managerRole);
        $other = $this->createUserWithRole($this->userRole);

        $project = $this->createProject($creator);
        $task = $this->createTask($creator, $project, $other);

        $this->assertTrue($this->policy->update($admin, $task));
        $this->assertTrue($this->policy->update($creator, $task));
        $this->assertTrue($this->policy->update($other, $task));
    }

    public function test_only_admin_or_creator_can_delete_task(): void
    {
        $admin = $this->createUserWithRole($this->adminRole);
        $creator = $this->createUserWithRole($this->managerRole);
        $other = $this->createUserWithRole($this->userRole);

        $project = $this->createProject($creator);
        $task = $this->createTask($creator, $project, $other);

        $this->assertTrue($this->policy->delete($admin, $task));
        $this->assertTrue($this->policy->delete($creator, $task));
        $this->assertFalse($this->policy->delete($other, $task));
    }
}
