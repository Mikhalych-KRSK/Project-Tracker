<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface UserRepositoryInterface
{
    public function paginate(int $perPage = 15): LengthAwarePaginator;

    public function find(int $id): ?User;

    public function findOrFail(int $id): User;

    public function update(int $id, array $data): bool;

    public function getTopFiveByCreatedTasks(): Collection;
}
