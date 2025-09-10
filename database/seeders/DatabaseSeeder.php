<?php

namespace Database\Seeders;

use App\Enums\ProjectStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\UserStatus;
use App\Models\Project;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $adminRole = Role::create([
            'slug' => 'admin',
            'name' => 'Администратор',
            'permissions' => [],
            'is_active' => true,
        ]);

        $managerRole = Role::create([
            'slug' => 'manager',
            'name' => 'Менеджер',
            'permissions' => [],
            'is_active' => true,
        ]);

        $userRole = Role::create([
            'slug' => 'user',
            'name' => 'Пользователь',
            'permissions' => [],
            'is_active' => true,
        ]);

        $admin = User::factory()->count(1)->create([
            'email' => 'admin@example.com',
            'password' => Hash::make('admin123!'),
            'role_id' => $adminRole->id,
            'status' => UserStatus::ACTIVE,
        ])->first();

        $manager = User::factory()->count(1)->create([
            'email' => 'manager@example.com',
            'password' => Hash::make('manager123!'),
            'role_id' => $managerRole->id,
            'status' => UserStatus::ACTIVE,
        ])->first();

        User::factory()->count(1)->create([
            'role_id' => $managerRole->id,
            'status' => UserStatus::ACTIVE,
        ]);

        User::factory()->count(1)->create([
            'email' => 'user@example.com',
            'password' => Hash::make('user123!'),
            'role_id' => $userRole->id,
            'status' => UserStatus::ACTIVE,
        ]);

        User::factory()->count(4)->create([
            'role_id' => $userRole->id,
            'status' => UserStatus::ACTIVE,
        ]);

        $activeProject = Project::factory()->count(1)->create([
            'status' => ProjectStatus::ACTIVE,
            'created_by' => $admin->id,
        ])->first();

        Task::factory()->count(5)->create([
            'project_id' => $activeProject->id,
            'assigned_to' => User::whereHas('role', function ($query) use ($userRole) {
                $query->where('role_id', $userRole->id);
            })->inRandomOrder()->first(),
            'created_by' => $admin->id,
        ]);

        Task::factory()->count(5)->create([
            'project_id' => $activeProject->id,
            'assigned_to' => User::whereHas('role', function ($query) use ($userRole) {
                $query->where('role_id', $userRole->id);
            })->inRandomOrder()->first(),
            'created_by' => $admin->id,
            'status' => TaskStatus::IN_PROGRESS,
        ]);

        Task::factory()->count(5)->create([
            'project_id' => $activeProject->id,
            'assigned_to' => User::whereHas('role', function ($query) use ($userRole) {
                $query->where('role_id', $userRole->id);
            })->inRandomOrder()->first(),
            'created_by' => $admin->id,
            'status' => TaskStatus::COMPLETED,
        ]);

        Task::factory()->count(1)->create([
            'project_id' => $activeProject->id,
            'assigned_to' => User::whereHas('role', function ($query) use ($userRole) {
                $query->where('role_id', $userRole->id);
            })->inRandomOrder()->first(),
            'created_by' => $admin->id,
            'priority' => TaskPriority::HIGH,
        ]);

        Task::factory()->count(1)->create([
            'project_id' => $activeProject->id,
            'assigned_to' => User::whereHas('role', function ($query) use ($userRole) {
                $query->where('role_id', $userRole->id);
            })->inRandomOrder()->first(),
            'created_by' => $admin->id,
            'priority' => TaskPriority::LOW,
        ]);

        Task::factory()->count(5)->create([
            'project_id' => $activeProject->id,
            'assigned_to' => User::whereHas('role', function ($query) use ($userRole) {
                $query->where('role_id', $userRole->id);
            })->inRandomOrder()->first(),
            'created_by' => $admin->id,
            'due_date' => now()->subWeek(),
        ]);

        $completedProject = Project::factory()->count(1)->create([
            'status' => ProjectStatus::COMPLETED,
            'created_by' => $admin->id,
        ])->first();

        Task::factory()->count(5)->create([
            'project_id' => $completedProject->id,
            'assigned_to' => User::whereHas('role', function ($query) use ($userRole) {
                $query->where('role_id', $userRole->id);
            })->inRandomOrder()->first(),
            'created_by' => $admin->id,
        ]);

        $archivedProject = Project::factory()->count(1)->create([
            'status' => ProjectStatus::ARCHIVED,
            'created_by' => $manager->id,
        ])->first();

        Task::factory()->count(5)->create([
            'project_id' => $archivedProject->id,
            'assigned_to' => User::whereHas('role', function ($query) use ($userRole) {
                $query->where('role_id', $userRole->id);
            })->inRandomOrder()->first(),
            'created_by' => $manager->id,
        ]);
    }
}
