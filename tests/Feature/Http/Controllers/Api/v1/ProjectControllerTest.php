<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Api\v1;

use App\Enums\ProjectStatus;
use App\Http\Resources\ApiResponse;
use App\Http\Resources\ProjectResource;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Response;
use Tests\TestCase;
use Tests\Traits\HasTestRoles;

class ProjectControllerTest extends TestCase
{
    use HasTestRoles, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpRoles();
    }

    public function test_can_admin_get_paginated_projects(): void
    {
        $admin = $this->createUserWithRole($this->adminRole);

        Project::factory()->count(1)->create([
            'status' => ProjectStatus::ACTIVE,
            'created_by' => $admin->id,
        ]);

        Project::factory()->count(1)->create([
            'status' => ProjectStatus::COMPLETED,
            'created_by' => $admin->id,
        ]);

        Project::factory()->count(1)->create([
            'status' => ProjectStatus::ARCHIVED,
            'created_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)
            ->getJson('/api/v1/projects');

        $projects = Project::paginate(15);

        $expected = (new ApiResponse(
            ProjectResource::collection($projects),
            'Проекты получены',
            Response::HTTP_OK
        ))
            ->response()
            ->getData(true);

        $this->assertSame($response->json(), $expected);
    }

    public function test_manager_can_get_paginated_projects(): void
    {
        $manager = $this->createUserWithRole($this->managerRole);

        Project::factory()->count(1)->create([
            'status' => ProjectStatus::ACTIVE,
            'created_by' => $manager->id,
        ]);

        Project::factory()->count(1)->create([
            'status' => ProjectStatus::COMPLETED,
            'created_by' => $manager->id,
        ]);

        Project::factory()->count(1)->create([
            'status' => ProjectStatus::ARCHIVED,
            'created_by' => $manager->id,
        ]);

        $response = $this->actingAs($manager)
            ->getJson('/api/v1/projects');

        $projects = Project::paginate(15);

        $expected = (new ApiResponse(
            ProjectResource::collection($projects),
            'Проекты получены',
            Response::HTTP_OK
        ))
            ->response()
            ->getData(true);

        $this->assertSame($response->json(), $expected);
    }

    public function test_user_cannot_get_paginated_projects(): void
    {
        $user = $this->createUserWithRole($this->userRole);

        $this->actingAs($user)
            ->getJson('/api/v1/projects')
            ->assertStatus(Response::HTTP_FORBIDDEN);
    }

    public function test_requires_authentication(): void
    {
        $this->getJson('/api/v1/projects')
            ->assertStatus(Response::HTTP_UNAUTHORIZED);
    }

    public function test_admin_can_create_project(): void
    {
        $admin = $this->createUserWithRole($this->adminRole);

        $payload = [
            'name' => 'Test project',
            'description' => 'Test project description',
            'status' => ProjectStatus::ACTIVE,
        ];

        $response = $this->actingAs($admin)
            ->postJson('/api/v1/projects', $payload);

        $response->assertStatus(Response::HTTP_CREATED);

        $project = Project::firstOrFail();

        $expected = (new ApiResponse(
            new ProjectResource($project),
            'Проект создан',
            Response::HTTP_CREATED
        ))
            ->response()
            ->getData(true);

        $this->assertSame($response->json(), $expected);
    }

    public function test_manager_can_create_project(): void
    {
        $manager = $this->createUserWithRole($this->managerRole);

        $payload = [
            'name' => 'Test project',
            'description' => 'Test project description',
            'status' => ProjectStatus::ACTIVE,
        ];

        $response = $this->actingAs($manager)
            ->postJson('/api/v1/projects', $payload);

        $response->assertStatus(Response::HTTP_CREATED);

        $project = Project::firstOrFail();

        $expected = (new ApiResponse(
            new ProjectResource($project),
            'Проект создан',
            Response::HTTP_CREATED
        ))
            ->response()
            ->getData(true);

        $this->assertSame($response->json(), $expected);
    }

    public function test_user_cannot_create_project(): void
    {
        $user = $this->createUserWithRole($this->userRole);

        $payload = [
            'name' => 'Test project',
            'description' => 'Test project description',
            'status' => ProjectStatus::ACTIVE,
        ];

        $response = $this->actingAs($user)
            ->postJson('/api/v1/projects', $payload);

        $response->assertStatus(Response::HTTP_FORBIDDEN);

        $this->assertDatabaseEmpty('projects');
    }

    public function test_admin_can_update_any_project(): void
    {
        $admin = $this->createUserWithRole($this->adminRole);
        $manager = $this->createUserWithRole($this->managerRole);

        $project = Project::factory()->count(1)->create([
            'status' => ProjectStatus::COMPLETED,
            'created_by' => $manager->id,
        ])->first();

        $updateData = [
            'name' => 'Updated',
        ];

        $this->actingAs($admin)
            ->putJson("/api/v1/projects/{$project->id}", $updateData)
            ->assertStatus(Response::HTTP_NO_CONTENT);

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'name' => 'Updated',
        ]);
    }

    public function test_manager_can_update_own_project(): void
    {
        $manager = $this->createUserWithRole($this->managerRole);

        $project = Project::factory()->count(1)->create([
            'status' => ProjectStatus::COMPLETED,
            'created_by' => $manager->id,
        ])->first();

        $updateData = [
            'name' => 'Updated',
        ];

        $this->actingAs($manager)
            ->putJson("/api/v1/projects/{$project->id}", $updateData)
            ->assertStatus(Response::HTTP_NO_CONTENT);

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'name' => 'Updated',
        ]);
    }

    public function test_manager_cannot_update_other_project(): void
    {
        $manager = $this->createUserWithRole($this->managerRole);
        $otherManager = $this->createUserWithRole($this->managerRole);

        $project = Project::factory()->count(1)->create([
            'status' => ProjectStatus::COMPLETED,
            'created_by' => $manager->id,
        ])->first();

        $updateData = [
            'name' => 'Updated',
        ];

        $this->actingAs($otherManager)
            ->putJson("/api/v1/projects/{$project->id}", $updateData)
            ->assertStatus(Response::HTTP_FORBIDDEN);

        $this->assertDatabaseMissing('projects', [
            'id' => $project->id,
            'name' => 'Updated',
        ]);
    }

    public function test_returns_single_project(): void
    {
        $admin = $this->createUserWithRole($this->adminRole);

        $project = Project::factory()->count(1)->create([
            'status' => ProjectStatus::COMPLETED,
            'created_by' => $admin->id,
        ])->first();

        $response = $this->actingAs($admin)
            ->getJson("/api/v1/projects/{$project->id}");

        $response->assertStatus(Response::HTTP_OK);

        $project = Project::firstOrFail();

        $expected = (new ApiResponse(
            ProjectResource::make($project),
            'Проект получен',
            Response::HTTP_OK
        ))
            ->response()
            ->getData(true);

        $this->assertSame($response->json(), $expected);
    }

    public function test_returns_404_for_nonexistent_project(): void
    {
        $admin = $this->createUserWithRole($this->adminRole);

        $this->actingAs($admin)
            ->getJson('/api/v1/projects/9999')
            ->assertStatus(Response::HTTP_NOT_FOUND);
    }

    public function test_admin_can_delete_any_project(): void
    {
        $admin = $this->createUserWithRole($this->adminRole);

        $project = Project::factory()->count(1)->create([
            'status' => ProjectStatus::COMPLETED,
            'created_by' => $admin->id,
        ])->first();

        $this->actingAs($admin)
            ->delete("/api/v1/projects/{$project->id}")
            ->assertStatus(Response::HTTP_NO_CONTENT);

        $this->assertDatabaseEmpty('projects');
    }

    public function test_manager_can_delete_own_project(): void
    {
        $manager = $this->createUserWithRole($this->managerRole);

        $project = Project::factory()->count(1)->create([
            'status' => ProjectStatus::COMPLETED,
            'created_by' => $manager->id,
        ])->first();

        $this->actingAs($manager)
            ->delete("/api/v1/projects/{$project->id}")
            ->assertStatus(Response::HTTP_NO_CONTENT);

        $this->assertDatabaseEmpty('projects');
    }

    public function test_manager_cannot_delete_other_project(): void
    {
        $manager = $this->createUserWithRole($this->managerRole);
        $otherManager = $this->createUserWithRole($this->managerRole);

        $project = Project::factory()->count(1)->create([
            'status' => ProjectStatus::COMPLETED,
            'created_by' => $manager->id,
        ])->first();

        $this->actingAs($otherManager)
            ->delete("/api/v1/projects/{$project->id}")
            ->assertStatus(Response::HTTP_FORBIDDEN);

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
        ]);
    }
}
