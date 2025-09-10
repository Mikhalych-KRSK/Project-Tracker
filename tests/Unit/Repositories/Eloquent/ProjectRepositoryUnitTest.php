<?php

declare(strict_types=1);

namespace Tests\Unit\Repositories\Eloquent;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use App\Repositories\Eloquent\ProjectRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\HasTestRoles;

class ProjectRepositoryUnitTest extends TestCase
{
    use HasTestRoles, RefreshDatabase;

    private ProjectRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new ProjectRepository;
        $this->setUpRoles();
    }

    private function createProject(User $creator, ProjectStatus $status = ProjectStatus::ACTIVE): Project
    {
        return Project::create([
            'name' => 'Project '.$creator->id,
            'description' => 'Test project',
            'status' => $status,
            'created_by' => $creator->id,
        ]);
    }

    public function test_can_paginate_projects_with_status_filter(): void
    {
        $manager = $this->createUserWithRole($this->managerRole);

        $this->createProject($manager, ProjectStatus::ACTIVE);
        $this->createProject($manager, ProjectStatus::ACTIVE);
        $this->createProject($manager, ProjectStatus::COMPLETED);

        $paginator = $this->repository->paginate(15, ProjectStatus::ACTIVE->value);

        $this->assertCount(2, $paginator->items());
        $this->assertEquals(ProjectStatus::ACTIVE, $paginator->items()[0]->status);
    }

    public function test_can_find_project_by_id(): void
    {
        $manager = $this->createUserWithRole($this->managerRole);
        $project = $this->createProject($manager);

        $found = $this->repository->find($project->id);

        $this->assertNotNull($found);
        $this->assertEquals($project->id, $found->id);
    }

    public function test_can_create_project(): void
    {
        $manager = $this->createUserWithRole($this->managerRole);

        $project = $this->repository->create([
            'name' => 'New Project',
            'description' => 'Test description',
            'status' => ProjectStatus::ACTIVE,
            'created_by' => $manager->id,
        ]);

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'name' => 'New Project',
        ]);
    }

    public function test_can_update_project(): void
    {
        $manager = $this->createUserWithRole($this->managerRole);
        $project = $this->createProject($manager);

        $result = $this->repository->update($project->id, [
            'name' => 'Updated Name',
        ]);

        $this->assertTrue($result);
        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'name' => 'Updated Name',
        ]);
    }

    public function test_can_delete_project(): void
    {
        $manager = $this->createUserWithRole($this->managerRole);
        $project = $this->createProject($manager);

        $result = $this->repository->delete($project->id);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('projects', [
            'id' => $project->id,
        ]);
    }

    public function test_can_count_projects(): void
    {
        $manager = $this->createUserWithRole($this->managerRole);
        $this->createProject($manager);
        $this->createProject($manager);
        $this->createProject($manager);

        $result = $this->repository->count();

        $this->assertEquals(3, $result);
    }
}
