<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Models\User;
use App\Repositories\Contracts\AuthRepositoryInterface;
use App\Services\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthServiceUnitTest extends TestCase
{
    use RefreshDatabase;

    private AuthService $service;

    private $mockRepo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mockRepo = $this->createMock(AuthRepositoryInterface::class);
        $this->service = new AuthService($this->mockRepo);
    }

    public function test_can_register_a_user(): void
    {
        $user = new User([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john@example.com',
            'role_id' => 1,
        ]);

        $this->mockRepo->expects($this->once())
            ->method('register')
            ->with($this->arrayHasKey('email'))
            ->willReturn($user);

        $result = $this->service->register([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'role_id' => 1,
        ]);

        $this->assertInstanceOf(User::class, $result);
        $this->assertEquals('John', $result->first_name);
    }

    public function test_can_login_a_user(): void
    {
        $this->mockRepo->expects($this->once())
            ->method('login')
            ->with(['email' => 'login@example.com', 'password' => 'secret'])
            ->willReturn('fake-token');

        $token = $this->service->login([
            'email' => 'login@example.com',
            'password' => 'secret',
        ]);

        $this->assertIsString($token);
        $this->assertEquals('fake-token', $token);
    }

    public function test_can_return_authenticated_user(): void
    {
        $user = new User([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john@example.com',
            'role_id' => 1,
        ]);

        $this->mockRepo->expects($this->once())
            ->method('user')
            ->willReturn($user);

        $currentUser = $this->service->user();

        $this->assertInstanceOf(User::class, $currentUser);
        $this->assertEquals('John', $currentUser->first_name);
    }

    public function test_can_logout_user(): void
    {
        $this->mockRepo->expects($this->once())
            ->method('logout')
            ->willReturnCallback(fn () => null);

        $this->service->logout();

        $this->assertTrue(true);
    }
}
