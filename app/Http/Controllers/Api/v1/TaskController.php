<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Task\StoreTaskRequest;
use App\Http\Requests\Task\UpdateTaskRequest;
use App\Http\Resources\ApiResponse;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use App\Services\TaskService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class TaskController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private TaskService $taskService) {}

    public function index(Request $request): ApiResponse
    {
        $this->authorize('viewAny', Task::class);

        $perPage = $request->get('perPage', 15);

        $filters = $request->only(['status', 'priority', 'project_id', 'assigned_to']);
        $sort = $request->get('sort', []);

        $tasks = $this->taskService->getTasksForUser($request->user(), $perPage, $filters, $sort);

        return new ApiResponse(
            TaskResource::collection($tasks),
            'Задачи получены',
            Response::HTTP_OK
        );
    }

    public function show(int $id): ApiResponse
    {
        $task = $this->taskService->getById($id);

        $this->authorize('view', $task);

        return new ApiResponse(
            TaskResource::make($task),
            'Задача получена',
            Response::HTTP_OK
        );
    }

    public function store(StoreTaskRequest $request): ApiResponse
    {
        $this->authorize('create', Task::class);

        $data = $request->validated();

        /** @var User $authUser */
        $authUser = Auth::user();

        $data['created_by'] = $authUser->id;

        $task = $this->taskService->create($data);

        return new ApiResponse(
            TaskResource::make($task),
            'Задача создана',
            Response::HTTP_CREATED
        );
    }

    public function update(int $id, UpdateTaskRequest $request): ApiResponse
    {
        $task = $this->taskService->getById($id);

        $this->authorize('update', $task);

        $this->taskService->update($id, $request->validated());

        return new ApiResponse(
            null,
            'Задача обновлена',
            Response::HTTP_NO_CONTENT
        );
    }

    public function destroy(int $id): ApiResponse
    {
        $task = $this->taskService->getById($id);

        $this->authorize('delete', $task);

        $this->taskService->delete($id);

        return new ApiResponse(
            null,
            'Задача удалена',
            Response::HTTP_NO_CONTENT
        );
    }
}
