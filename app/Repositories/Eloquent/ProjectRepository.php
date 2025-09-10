<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\Project;
use App\Repositories\Contracts\ProjectRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class ProjectRepository implements ProjectRepositoryInterface
{
    public function paginate(int $perPage = 15, ?string $status = null): LengthAwarePaginator
    {
        $query = Project::query();

        if ($status) {
            $query->where('status', $status);
        }

        $query->orderBy('created_at', 'desc');

        return $query->paginate($perPage);
    }

    public function find(int $id): ?Project
    {
        return Project::find($id);
    }

    public function findOrFail(int $id): Project
    {
        return Project::findOrFail($id);
    }

    public function create(array $data): Project
    {
        return Project::create($data);
    }

    public function update(int $id, array $data): bool
    {
        $project = $this->find($id);

        if (! $project) {
            return false;
        }

        return $project->update($data);
    }

    public function delete(int $id): bool
    {
        $project = $this->find($id);

        if (! $project) {
            return false;
        }

        return $project->delete();
    }

    public function count(): int
    {
        return Project::count();
    }
}
