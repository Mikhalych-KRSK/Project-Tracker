<?php

declare(strict_types=1);

namespace App\Services;

use App\Jobs\SendTaskAssignedEmail;
use App\Jobs\SendTaskStatusChangedEmail;
use App\Models\Task;
use App\Models\User;
use App\Repositories\Contracts\TaskRepositoryInterface;
use App\Services\Cache\StatisticsCacheService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class TaskService
{
    public function __construct(
        private TaskRepositoryInterface $taskRepository,
        private StatisticsCacheService $statisticsCacheService
    ) {}

    public function getTasksForUser(User $user, int $perPage = 15, array $filters = [], array $sort = []): LengthAwarePaginator
    {
        if ($user->isAdmin()) {
            return $this->taskRepository->paginate($perPage, $filters, $sort);
        }

        if ($user->isManager()) {
            $filters['project_created_by'] = $user->id;

            return $this->taskRepository->paginate($perPage, $filters, $sort);
        }

        $filters['assigned_to'] = $user->id;

        return $this->taskRepository->paginate($perPage, $filters, $sort);
    }

    public function getAll(int $perPage = 15, array $filters = [], array $sort = []): LengthAwarePaginator
    {
        return $this->taskRepository->paginate($perPage, $filters, $sort);
    }

    public function getById(int $id): Task
    {
        return $this->taskRepository->findOrFail($id);
    }

    public function create(array $data): Task
    {
        $task = $this->taskRepository->create($data);

        $this->statisticsCacheService->invalidate();

        SendTaskAssignedEmail::dispatch($task);

        return $task;
    }

    public function update(int $id, array $data): bool
    {
        $task = $this->taskRepository->find($id);

        if (! $task) {
            throw new ModelNotFoundException;
        }

        $updated = $this->taskRepository->update($id, $data);

        $this->statisticsCacheService->invalidate();

        if (isset($data['status']) && $data['status'] !== $task->status) {
            $task = $this->taskRepository->find($id);
            SendTaskStatusChangedEmail::dispatch($task);
        }

        return $updated;
    }

    public function delete(int $id): bool
    {
        $deleted = $this->taskRepository->delete($id);

        $this->statisticsCacheService->invalidate();

        return $deleted;
    }
}
