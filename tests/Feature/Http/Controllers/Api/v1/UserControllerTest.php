<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Api\v1;

use App\Http\Resources\ApiResponse;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Response;
use Tests\TestCase;
use Tests\Traits\HasTestRoles;

class UserControllerTest extends TestCase
{
    use HasTestRoles, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpRoles();
    }

    public function test_admin_can_get_paginated_users(): void
    {
        $admin = $this->createUserWithRole($this->adminRole);

        $this->createUserWithRole($this->userRole);
        $this->createUserWithRole($this->userRole);

        $response = $this->actingAs($admin)
            ->getJson('/api/v1/users');

        $response->assertStatus(Response::HTTP_OK);

        $users = User::paginate(15);

        $expected = (new ApiResponse(
            UserResource::collection($users),
            'Пользователи получены',
            Response::HTTP_OK
        ))
            ->response()
            ->getData(true);

        $this->assertSame($response->json(), $expected);
    }

    public function test_manager_can_get_paginated_users(): void
    {
        $manager = $this->createUserWithRole($this->managerRole);

        $this->createUserWithRole($this->userRole);
        $this->createUserWithRole($this->userRole);

        $response = $this->actingAs($manager)
            ->getJson('/api/v1/users');

        $response->assertStatus(Response::HTTP_OK);

        $users = User::paginate(15);

        $expected = (new ApiResponse(
            UserResource::collection($users),
            'Пользователи получены',
            Response::HTTP_OK
        ))
            ->response()
            ->getData(true);

        $this->assertSame($response->json(), $expected);
    }

    public function test_user_cannot_get_paginated_users(): void
    {
        $user = $this->createUserWithRole($this->userRole);

        $this->actingAs($user)
            ->getJson('/api/v1/users')
            ->assertStatus(Response::HTTP_FORBIDDEN);
    }

    public function test_requires_authentication()
    {
        $this->getJson('/api/v1/users')
            ->assertStatus(Response::HTTP_UNAUTHORIZED);
    }

    public function test_admin_can_update_any_user(): void
    {
        $admin = $this->createUserWithRole($this->adminRole);
        $user = $this->createUserWithRole($this->userRole, [
            'first_name' => 'John',
            'email' => 'john@example.com',
        ]);

        $updateData = [
            'first_name' => 'Updated',
        ];

        $this->actingAs($admin)
            ->putJson("/api/v1/users/{$user->id}", $updateData)
            ->assertStatus(Response::HTTP_NO_CONTENT);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'first_name' => 'Updated',
            'email' => 'john@example.com',
        ]);
    }

    public function test_user_can_update_own_profile(): void
    {
        $user = $this->createUserWithRole($this->userRole, [
            'first_name' => 'John',
            'email' => 'john@example.com',
        ]);

        $updateData = [
            'first_name' => 'Updated',
        ];

        $this->actingAs($user)
            ->putJson("/api/v1/users/{$user->id}", $updateData)
            ->assertStatus(Response::HTTP_NO_CONTENT);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'first_name' => 'Updated',
        ]);
    }

    public function test_returns_single_user(): void
    {
        $user = $this->createUserWithRole($this->userRole);

        $response = $this->actingAs($user)
            ->getJson("/api/v1/users/{$user->id}");

        $response->assertStatus(Response::HTTP_OK);

        $user = User::first();

        $expected = (new ApiResponse(
            UserResource::make($user),
            'Пользователь получен',
            Response::HTTP_OK
        ))
            ->response()
            ->getData(true);

        $this->assertSame($response->json(), $expected);
    }

    public function test_returns_404_for_nonexistent_user(): void
    {
        $admin = $this->createUserWithRole($this->adminRole);

        $this->actingAs($admin)
            ->getJson('/api/v1/users/9999')
            ->assertStatus(Response::HTTP_NOT_FOUND);
    }

    public function test_prevents_users_from_viewing_other_profiles(): void
    {
        $user1 = $this->createUserWithRole($this->userRole);
        $user2 = $this->createUserWithRole($this->userRole);

        $this->actingAs($user1)
            ->getJson("/api/v1/users/{$user2->id}")
            ->assertStatus(Response::HTTP_FORBIDDEN);
    }

    public function test_user_cannot_update_other_users(): void
    {
        $user1 = $this->createUserWithRole($this->userRole);
        $user2 = $this->createUserWithRole($this->userRole);

        $updateData = ['first_name' => 'Other Name'];

        $this->actingAs($user1)
            ->putJson("/api/v1/users/{$user2->id}", $updateData)
            ->assertStatus(Response::HTTP_FORBIDDEN);

        $this->assertDatabaseMissing('users', [
            'id' => $user2->id,
            'first_name' => 'Other Name',
        ]);
    }

    public function test_uses_different_validation_for_admin_and_regular_users(): void
    {
        $admin = $this->createUserWithRole($this->adminRole);
        $user = $this->createUserWithRole($this->userRole);
        $targetUser = $this->createUserWithRole($this->userRole);

        $adminData = [
            'role_id' => $this->adminRole->id,
        ];

        $this->actingAs($admin)
            ->putJson("/api/v1/users/{$targetUser->id}", $adminData)
            ->assertStatus(Response::HTTP_NO_CONTENT);

        $this->actingAs($user)
            ->putJson("/api/v1/users/{$targetUser->id}", $adminData)
            ->assertStatus(Response::HTTP_FORBIDDEN);
    }
}
