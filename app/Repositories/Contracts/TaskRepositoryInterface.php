<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Task;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface TaskRepositoryInterface
{
    public function paginate(int $perPage = 15, array $filters = [], array $sort = []): LengthAwarePaginator;

    public function find(int $id): ?Task;

    public function findOrFail(int $id): Task;

    public function create(array $data): Task;

    public function update(int $id, array $data): bool;

    public function delete(int $id): bool;

    public function count(): int;

    public function getOverdueTasks(): Collection;
}
