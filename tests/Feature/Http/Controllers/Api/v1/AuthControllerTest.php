<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Api\v1;

use App\Http\Resources\ApiResponse;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
use Tests\Traits\HasTestRoles;

class AuthControllerTest extends TestCase
{
    use HasTestRoles, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpRoles();
    }

    public function test_can_register_user(): void
    {
        $payload = [
            'first_name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ];

        $response = $this->postJson('/api/v1/register', $payload);

        $response->assertStatus(Response::HTTP_CREATED);

        $user = User::firstOrFail();

        $expected = (new ApiResponse(
            new UserResource($user),
            'Пользователь зарегистрирован',
            Response::HTTP_CREATED
        ))
            ->response()
            ->getData(true);

        $this->assertEquals($expected['status'], $response->json('status'));

        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
        ]);
    }

    public function test_can_login_user(): void
    {
        $password = 'secret123';

        $user = $this->createUserWithRole($this->userRole, [
            'password' => Hash::make($password),
        ]);

        $payload = [
            'email' => $user->email,
            'password' => $password,
        ];

        $response = $this->postJson('/api/v1/login', $payload);

        $response->assertStatus(Response::HTTP_OK);

        $expected = (new ApiResponse([
            'user' => new UserResource($user),
            'token' => $user->tokens()->first()->plainTextToken,
        ], 'Пользователь авторизован', Response::HTTP_OK))
            ->response()
            ->getData(true);

        $this->assertEquals($expected['status'], $response->json('status'));
        $this->assertArrayHasKey('token', $response->json('data'));
    }

    public function test_cannot_login_with_invalid_credentials(): void
    {
        $user = $this->createUserWithRole($this->userRole, [
            'password' => Hash::make('correct-password'),
        ]);

        $payload = [
            'email' => $user->email,
            'password' => 'wrong-password',
        ];

        $response = $this->postJson('/api/v1/login', $payload);

        $response->assertStatus(Response::HTTP_UNAUTHORIZED);

        $expected = (new ApiResponse(
            null,
            'Неверный логин или пароль',
            Response::HTTP_UNAUTHORIZED
        ))
            ->response()
            ->getData(true);

        $this->assertEquals($expected, $response->json());
    }

    public function test_can_get_authenticated_user(): void
    {
        $user = $this->createUserWithRole($this->userRole);

        $response = $this->actingAs($user)
            ->getJson('/api/v1/user');

        $response->assertStatus(Response::HTTP_OK);

        $expected = (new ApiResponse(
            new UserResource($user),
            'Получен текущий пользователь',
            Response::HTTP_OK
        ))
            ->response()
            ->getData(true);

        $this->assertEquals($expected, $response->json());
    }

    public function test_can_logout_user(): void
    {
        $user = $this->createUserWithRole($this->userRole);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/logout');

        $response->assertStatus(Response::HTTP_NO_CONTENT);

        $this->refreshApplication();

        $response = $this->getJson('/api/v1/user');

        $response->assertStatus(Response::HTTP_UNAUTHORIZED);
    }
}
