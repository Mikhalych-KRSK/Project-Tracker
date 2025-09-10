<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Repositories\Contracts\AuthRepositoryInterface;

class AuthService
{
    public function __construct(private AuthRepositoryInterface $authRepository) {}

    public function register(array $data): User
    {
        if (isset($data['avatar']) && $data['avatar'] instanceof \Illuminate\Http\UploadedFile) {
            $data['avatar'] = $data['avatar']->store('avatars', 'public');
        }

        return $this->authRepository->register($data);
    }

    public function login(array $credentials): string
    {
        return $this->authRepository->login($credentials);
    }

    public function user(): ?User
    {
        return $this->authRepository->user();
    }

    public function logout(): void
    {
        $this->authRepository->logout();
    }
}
