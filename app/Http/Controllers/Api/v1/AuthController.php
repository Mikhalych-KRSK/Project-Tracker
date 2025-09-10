<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\ApiResponse;
use App\Http\Resources\UserResource;
use App\Services\AuthService;
use Illuminate\Http\Response;

class AuthController extends Controller
{
    public function __construct(private AuthService $authService) {}

    public function register(RegisterRequest $registerRequest): ApiResponse
    {
        $user = $this->authService->register($registerRequest->validated());

        return new ApiResponse(
            UserResource::make($user),
            'Пользователь зарегистрирован',
            Response::HTTP_CREATED
        );
    }

    public function login(LoginRequest $request): ApiResponse
    {
        $token = $this->authService->login($request->validated());

        return new ApiResponse(
            ['token' => $token],
            'Пользователь авторизован',
            Response::HTTP_OK,
        );
    }

    public function user(): ApiResponse
    {
        $user = $this->authService->user();

        return new ApiResponse(
            UserResource::make($user),
            'Получен текущий пользователь',
            Response::HTTP_OK,
        );
    }

    public function logout(): ApiResponse
    {
        $this->authService->logout();

        return new ApiResponse(
            null,
            'Пользователь вышел',
            Response::HTTP_NO_CONTENT,
        );
    }
}
