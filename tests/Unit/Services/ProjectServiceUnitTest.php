<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Enums\ProjectStatus;
use App\Jobs\SendProjectStatusChangedEmail;
use App\Models\Project;
use App\Repositories\Contracts\ProjectRepositoryInterface;
use App\Services\Cache\StatisticsCacheService;
use App\Services\ProjectService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class ProjectServiceUnitTest extends TestCase
{
    private ProjectService $service;

    private $mockRepo;

    private $cacheMockService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mockRepo = $this->createMock(ProjectRepositoryInterface::class);
        $this->cacheMockService = $this->createMock(StatisticsCacheService::class);
        $this->service = new ProjectService($this->mockRepo, $this->cacheMockService);
    }

    public function test_can_paginate_projects(): void
    {
        $items = collect([
            new Project(['name' => 'Project 1', 'status' => ProjectStatus::ACTIVE]),
            new Project(['name' => 'Project 2', 'status' => ProjectStatus::ACTIVE]),
        ]);

        $paginated = new LengthAwarePaginator(
            $items,
            $items->count(),
            15,
            1
        );

        $this->mockRepo->expects($this->once())
            ->method('paginate')
            ->with(15, null)
            ->willReturn($paginated);

        $result = $this->service->getAll();

        $this->assertSame($paginated, $result);
    }

    public function test_can_get_project_by_id(): void
    {
        $project = new Project(['name' => 'Test Project', 'status' => ProjectStatus::ACTIVE]);

        $this->mockRepo->expects($this->once())
            ->method('findOrFail')
            ->with(1)
            ->willReturn($project);

        $result = $this->service->getById(1);

        $this->assertSame($project, $result);
    }

    public function test_can_create_project(): void
    {
        $data = [
            'name' => 'New Project',
            'description' => 'Desc',
            'status' => ProjectStatus::ACTIVE,
            'created_by' => 1,
        ];

        $project = new Project($data);

        $this->mockRepo->expects($this->once())
            ->method('create')
            ->with($data)
            ->willReturn($project);

        $result = $this->service->create($data);

        $this->assertSame($project, $result);
    }

    public function test_can_update_project_and_dispatch_email_job(): void
    {
        $project = new Project([
            'id' => 1,
            'name' => 'Old Project',
            'status' => ProjectStatus::ACTIVE,
            'created_by' => 1,
        ]);

        $data = [
            'status' => ProjectStatus::COMPLETED,
            'name' => 'Updated Project',
        ];

        $this->mockRepo->expects($this->any())
            ->method('find')
            ->with(1)
            ->willReturn($project);
        $this->mockRepo->expects($this->once())
            ->method('update')
            ->with(1, $data)
            ->willReturn(true);

        Bus::fake();

        $result = $this->service->update(1, $data);

        $this->assertTrue($result);

        Bus::assertDispatched(SendProjectStatusChangedEmail::class, function ($job) use ($project) {
            return $job->project->id === $project->id;
        });
    }

    public function test_can_delete_project(): void
    {
        $this->mockRepo->expects($this->once())
            ->method('delete')
            ->with(1)
            ->willReturn(true);

        $result = $this->service->delete(1);

        $this->assertTrue($result);
    }
}
