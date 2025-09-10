<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\AdminUpdateUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\ApiResponse;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private UserService $userService) {}

    public function index(Request $request): ApiResponse
    {
        $this->authorize('viewAny', User::class);

        $perPage = (int) $request->get('perPage', 15);

        $users = $this->userService->getAll($perPage);

        return new ApiResponse(
            UserResource::collection($users),
            'Пользователи получены',
            Response::HTTP_OK,
        );
    }

    public function show(int $id): ApiResponse
    {
        $user = $this->userService->getById($id);

        $this->authorize('view', $user);

        return new ApiResponse(
            UserResource::make($user),
            'Пользователь получен',
            Response::HTTP_OK,
        );
    }

    public function update(int $id, Request $request): ApiResponse
    {
        $user = $this->userService->getById($id);

        $this->authorize('update', $user);

        /** @var User $authUser */
        $authUser = Auth::user();
        $isAdmin = $authUser->isAdmin();

        if ($isAdmin) {
            $validated = validator($request->all(), (new AdminUpdateUserRequest)->rules())->validate();
        } else {
            $validated = validator($request->all(), (new UpdateUserRequest)->rules())->validate();
        }

        $this->userService->update($id, $validated, $isAdmin);

        return new ApiResponse(
            null,
            'Пользователь обновлен',
            Response::HTTP_NO_CONTENT,
        );
    }
}
