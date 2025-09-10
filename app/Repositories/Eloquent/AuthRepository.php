<?php

namespace App\Repositories\Eloquent;

use App\Enums\UserStatus;
use App\Exceptions\Auth\InvalidCredentialsException;
use App\Models\Role;
use App\Models\User;
use App\Repositories\Contracts\AuthRepositoryInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthRepository implements AuthRepositoryInterface
{
    public function register(array $data): User
    {
        return User::create([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'] ?? null,
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role_id' => Role::where('slug', 'user')->value('id'),
            'status' => UserStatus::ACTIVE,
            'avatar' => $data['avatar'] ?? null,
            'phone' => $data['phone'] ?? null,
        ]);
    }

    public function login(array $credentials): string
    {
        if (! Auth::attempt($credentials)) {
            throw new InvalidCredentialsException;
        }

        /** @var User $user */
        $user = Auth::user();

        return $user->createToken('api-token')->plainTextToken;
    }

    public function user(): ?User
    {
        return Auth::user();
    }

    public function logout(): void
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user) {
            $user->tokens()->delete();
        }
    }
}
