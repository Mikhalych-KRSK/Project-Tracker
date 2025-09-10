<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\User;

interface AuthRepositoryInterface
{
    public function register(array $data): User;

    public function login(array $credentials): string;

    public function user(): ?User;

    public function logout(): void;
}
