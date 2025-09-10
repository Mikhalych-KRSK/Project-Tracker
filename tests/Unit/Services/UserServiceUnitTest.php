<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\UserService;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class UserServiceUnitTest extends TestCase
{
    private UserService $service;

    private $mockRepo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mockRepo = $this->createMock(UserRepositoryInterface::class);
        $this->service = new UserService($this->mockRepo);
    }

    public function test_can_paginate_users(): void
    {
        $users = collect([
            new User(['first_name' => 'John', 'last_name' => 'Doe']),
            new User(['first_name' => 'Jane', 'last_name' => 'Smith']),
        ]);

        $paginated = new LengthAwarePaginator($users, $users->count(), 15, 1);

        $this->mockRepo->expects($this->once())
            ->method('paginate')
            ->with(15)
            ->willReturn($paginated);

        $result = $this->service->getAll();

        $this->assertSame($paginated, $result);
    }

    public function test_can_get_user_by_id(): void
    {
        $user = new User(['first_name' => 'John', 'last_name' => 'Doe']);

        $this->mockRepo->expects($this->once())
            ->method('findOrFail')
            ->with(1)
            ->willReturn($user);

        $result = $this->service->getById(1);

        $this->assertSame($user, $result);
    }

    public function test_can_update_user(): void
    {
        $data = ['first_name' => 'Updated', 'last_name' => 'User'];

        $this->mockRepo->expects($this->once())
            ->method('update')
            ->with(1, $data)
            ->willReturn(true);

        $result = $this->service->update(1, $data);

        $this->assertTrue($result);
    }
}
