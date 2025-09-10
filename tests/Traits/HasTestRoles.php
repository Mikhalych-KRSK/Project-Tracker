<?php

declare(strict_types=1);

namespace Tests\Traits;

use App\Models\Role;
use App\Models\User;

trait HasTestRoles
{
    protected Role $adminRole;

    protected Role $managerRole;

    protected Role $userRole;

    protected function setUpRoles(): void
    {
        $this->adminRole = Role::firstOrCreate([
            'slug' => 'admin',
            'name' => 'Администратор',
            'permissions' => json_encode([]),
            'is_active' => true,
        ]);

        $this->managerRole = Role::firstOrCreate([
            'slug' => 'manager',
            'name' => 'Менеджер',
            'permissions' => json_encode([]),
            'is_active' => true,
        ]);

        $this->userRole = Role::firstOrCreate([
            'slug' => 'user',
            'name' => 'Пользователь',
            'permissions' => json_encode([]),
            'is_active' => true,
        ]);
    }

    protected function createUserWithRole(Role $role, array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role_id' => $role->id,
        ], $attributes));
    }
}
