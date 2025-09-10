<?php

declare(strict_types=1);

namespace App\Services;

use App\Jobs\SendProjectStatusChangedEmail;
use App\Models\Project;
use App\Repositories\Contracts\ProjectRepositoryInterface;
use App\Services\Cache\StatisticsCacheService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class ProjectService
{
    public function __construct(
        private ProjectRepositoryInterface $projectRepository,
        private StatisticsCacheService $statisticsCacheService,
    ) {}

    public function getAll(int $perPage = 15, ?string $status = null): LengthAwarePaginator
    {
        return $this->projectRepository->paginate($perPage, $status);
    }

    public function getById(int $id): Project
    {
        return $this->projectRepository->findOrFail($id);
    }

    public function create(array $data): Project
    {
        $project = $this->projectRepository->create($data);

        $this->statisticsCacheService->invalidate();

        return $project;
    }

    public function update(int $id, array $data): bool
    {
        $project = $this->projectRepository->find($id);

        if (! $project) {
            throw new ModelNotFoundException;
        }

        $updated = $this->projectRepository->update($id, $data);

        $this->statisticsCacheService->invalidate();

        if (isset($data['status']) && $data['status'] !== $project->status) {
            $project = $this->projectRepository->find($id);
            SendProjectStatusChangedEmail::dispatch($project);
        }

        return $updated;
    }

    public function delete(int $id): bool
    {
        $deleted = $this->projectRepository->delete($id);

        $this->statisticsCacheService->invalidate();

        return $deleted;
    }
}
