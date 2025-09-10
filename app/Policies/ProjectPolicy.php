<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdminOrManager();
    }

    public function view(User $user, Project $project): bool
    {
        return $user->isAdmin() || $project->created_by === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isAdminOrManager();
    }

    public function update(User $user, Project $project): bool
    {
        return $user->isAdmin() || $project->created_by === $user->id;
    }

    public function delete(User $user, Project $project): bool
    {
        return $user->isAdmin() || $project->created_by === $user->id;
    }

    public function restore(User $user, Project $project): bool
    {
        return false;
    }

    public function forceDelete(User $user, Project $project): bool
    {
        return false;
    }
}
