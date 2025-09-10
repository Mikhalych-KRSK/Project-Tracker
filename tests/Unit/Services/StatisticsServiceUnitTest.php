<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Repositories\Contracts\ProjectRepositoryInterface;
use App\Repositories\Contracts\TaskRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\Cache\StatisticsCacheService;
use App\Services\StatisticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class StatisticsServiceUnitTest extends TestCase
{
    use RefreshDatabase;

    private StatisticsService $service;

    private $projectMockRepo;

    private $taskMockRepo;

    private $userMockRepo;

    private $cacheMockService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->projectMockRepo = $this->createMock(ProjectRepositoryInterface::class);
        $this->taskMockRepo = $this->createMock(TaskRepositoryInterface::class);
        $this->userMockRepo = $this->createMock(UserRepositoryInterface::class);
        $this->cacheMockService = $this->createMock(StatisticsCacheService::class);
        $this->service = new StatisticsService(
            $this->projectMockRepo,
            $this->taskMockRepo,
            $this->userMockRepo,
            $this->cacheMockService,
        );
    }

    public function test_can_get_total_statistics(): void
    {
        $expectedProjectsCount = 10;
        $expectedTasksCount = 25;

        $expectedOverdueTasks = new Collection([
            (object) ['id' => 1, 'title' => 'Task 1', 'due_date' => '2023-01-01'],
            (object) ['id' => 2, 'title' => 'Task 2', 'due_date' => '2023-01-02'],
            (object) ['id' => 3, 'title' => 'Task 3', 'due_date' => '2023-01-03'],
        ]);

        $expectedTopUsers = new Collection([
            (object) ['user_id' => 1, 'name' => 'John Doe', 'tasks_count' => 15],
            (object) ['user_id' => 2, 'name' => 'Jane Smith', 'tasks_count' => 10],
        ]);

        $expectedResult = [
            'total_projects_count' => $expectedProjectsCount,
            'total_tasks_count' => $expectedTasksCount,
            'overdue_tasks' => $expectedOverdueTasks,
            'top_5_users_by_created_tasks' => $expectedTopUsers,
        ];

        $this->cacheMockService->expects($this->once())
            ->method('get')
            ->with($this->isInstanceOf(\Closure::class))
            ->willReturnCallback(function ($callback) {
                return $callback();
            });

        $this->projectMockRepo->expects($this->once())
            ->method('count')
            ->willReturn($expectedProjectsCount);

        $this->taskMockRepo->expects($this->once())
            ->method('count')
            ->willReturn($expectedTasksCount);

        $this->taskMockRepo->expects($this->once())
            ->method('getOverdueTasks')
            ->willReturn($expectedOverdueTasks);

        $this->userMockRepo->expects($this->once())
            ->method('getTopFiveByCreatedTasks')
            ->willReturn($expectedTopUsers);

        $result = $this->service->getTotal();

        $this->assertIsArray($result);
        $this->assertArrayHasKey('total_projects_count', $result);
        $this->assertArrayHasKey('total_tasks_count', $result);
        $this->assertArrayHasKey('overdue_tasks', $result);
        $this->assertArrayHasKey('top_5_users_by_created_tasks', $result);

        $this->assertEquals($expectedProjectsCount, $result['total_projects_count']);
        $this->assertEquals($expectedTasksCount, $result['total_tasks_count']);
        $this->assertInstanceOf(Collection::class, $result['overdue_tasks']);
        $this->assertEquals($expectedOverdueTasks->count(), $result['overdue_tasks']->count());
        $this->assertInstanceOf(Collection::class, $result['top_5_users_by_created_tasks']);
        $this->assertEquals($expectedTopUsers->count(), $result['top_5_users_by_created_tasks']->count());
    }
}
