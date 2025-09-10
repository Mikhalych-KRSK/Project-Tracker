<?php

declare(strict_types=1);

namespace Tests\Unit\Policies;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use App\Policies\ProjectPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\HasTestRoles;

class ProjectPolicyUnitTest extends TestCase
{
    use HasTestRoles, RefreshDatabase;

    private ProjectPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new ProjectPolicy;
        $this->setUpRoles();
    }

    private function createProject(User $creator, string $name = 'Test Project', ProjectStatus $status = ProjectStatus::ACTIVE): Project
    {
        return Project::create([
            'name' => $name,
            'description' => 'Описание проекта',
            'status' => $status,
            'created_by' => $creator->id,
        ]);
    }

    public function test_admin_and_manager_can_view_any_projects(): void
    {
        $admin = $this->createUserWithRole($this->adminRole);
        $manager = $this->createUserWithRole($this->managerRole);
        $user = $this->createUserWithRole($this->userRole);

        $this->assertTrue($this->policy->viewAny($admin));
        $this->assertTrue($this->policy->viewAny($manager));
        $this->assertFalse($this->policy->viewAny($user));
    }

    public function test_user_cannot_view_unrelated_project(): void
    {
        $user = $this->createUserWithRole($this->userRole);
        $creator = $this->createUserWithRole($this->managerRole);
        $project = $this->createProject($creator);

        $this->assertFalse($this->policy->view($user, $project));
    }

    public function test_admin_and_manager_can_create_projects(): void
    {
        $admin = $this->createUserWithRole($this->adminRole);
        $manager = $this->createUserWithRole($this->managerRole);
        $user = $this->createUserWithRole($this->userRole);

        $this->assertTrue($this->policy->create($admin));
        $this->assertTrue($this->policy->create($manager));
        $this->assertFalse($this->policy->create($user));
    }

    public function test_only_admin_or_creator_can_update_project(): void
    {
        $admin = $this->createUserWithRole($this->adminRole);
        $creator = $this->createUserWithRole($this->managerRole);
        $other = $this->createUserWithRole($this->userRole);

        $project = $this->createProject($creator);

        $this->assertTrue($this->policy->update($admin, $project));
        $this->assertTrue($this->policy->update($creator, $project));
        $this->assertFalse($this->policy->update($other, $project));
    }

    public function test_only_admin_or_creator_can_delete_project(): void
    {
        $admin = $this->createUserWithRole($this->adminRole);
        $creator = $this->createUserWithRole($this->managerRole);
        $other = $this->createUserWithRole($this->userRole);

        $project = $this->createProject($creator);

        $this->assertTrue($this->policy->delete($admin, $project));
        $this->assertTrue($this->policy->delete($creator, $project));
        $this->assertFalse($this->policy->delete($other, $project));
    }
}
