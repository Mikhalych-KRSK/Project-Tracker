<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class UserRepository implements UserRepositoryInterface
{
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return User::paginate($perPage);
    }

    public function find(int $id): ?User
    {
        return User::find($id);
    }

    public function findOrFail(int $id): User
    {
        return User::findOrFail($id);
    }

    public function update(int $id, array $data): bool
    {
        $user = $this->find($id);

        if (! $user) {
            return false;
        }

        return $user->update($data);
    }

    public function getTopFiveByCreatedTasks(): Collection
    {
        return User::whereHas('tasks')
            ->withCount('tasks')
            ->orderByDesc('tasks_count')
            ->limit(5)
            ->get();
    }
}
