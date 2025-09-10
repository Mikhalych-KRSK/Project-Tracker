<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Api\v1;

use App\Enums\ProjectStatus;
use App\Http\Resources\ApiResponse;
use App\Http\Resources\StatisticsTotalResource;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Response;
use Tests\TestCase;
use Tests\Traits\HasTestRoles;

class StatisticsControllerTest extends TestCase
{
    use HasTestRoles, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpRoles();
    }

    public function test_can_get_total_statistics(): void
    {
        $admin = $this->createUserWithRole($this->adminRole);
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

        $response = $this->actingAs($admin)
            ->getJson('/api/v1/statistics');

        $response->assertStatus(Response::HTTP_OK);

        $statistics = [
            'total_projects_count' => Project::count(),
            'total_tasks_count' => Task::count(),
            'overdue_tasks' => Task::whereNotNull('due_date')
                ->where('due_date', '<', now())
                ->get(),
            'top_5_users_by_created_tasks' => User::whereHas('tasks')
                ->withCount('tasks')
                ->orderByDesc('tasks_count')
                ->limit(5)
                ->get(),
        ];

        $expected = (new ApiResponse(
            StatisticsTotalResource::make($statistics),
            'Статистика получена',
            Response::HTTP_OK,
        ))
            ->response()
            ->getData(true);

        $this->assertSame($response->json(), $expected);
    }
}
