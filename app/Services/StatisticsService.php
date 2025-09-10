<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\Contracts\ProjectRepositoryInterface;
use App\Repositories\Contracts\TaskRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\Cache\StatisticsCacheService;

class StatisticsService
{
    public function __construct(
        private ProjectRepositoryInterface $projectRepository,
        private TaskRepositoryInterface $taskRepository,
        private UserRepositoryInterface $userRepository,
        private StatisticsCacheService $statisticsCacheService,
    ) {}

    public function getTotal(): array
    {
        return $this->statisticsCacheService->get(function () {
            return [
                'total_projects_count' => $this->projectRepository->count(),
                'total_tasks_count' => $this->taskRepository->count(),
                'overdue_tasks' => $this->taskRepository->getOverdueTasks(),
                'top_5_users_by_created_tasks' => $this->userRepository->getTopFiveByCreatedTasks(),
            ];
        });
    }
}
