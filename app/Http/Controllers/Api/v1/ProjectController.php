<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\StoreProjectRequest;
use App\Http\Requests\Project\UpdateProjectRequest;
use App\Http\Resources\ApiResponse;
use App\Http\Resources\ProjectResource;
use App\Models\Project;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class ProjectController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private ProjectService $projectService) {}

    public function index(): ApiResponse
    {
        $this->authorize('viewAny', Project::class);

        $perPage = request()->get('perPage', 15);
        $status = request()->get('status');

        $projects = $this->projectService->getAll($perPage, $status);

        return new ApiResponse(
            ProjectResource::collection($projects),
            'Проекты получены',
            Response::HTTP_OK
        );
    }

    public function show(int $id): ApiResponse
    {
        $project = $this->projectService->getById($id);

        $this->authorize('view', $project);

        return new ApiResponse(
            ProjectResource::make($project),
            'Проект получен',
            Response::HTTP_OK
        );
    }

    public function store(StoreProjectRequest $request): ApiResponse
    {
        $this->authorize('create', Project::class);

        $data = $request->validated();

        /** @var User $authUser */
        $authUser = Auth::user();

        $data['created_by'] = $authUser->id;

        $project = $this->projectService->create($data);

        return new ApiResponse(
            ProjectResource::make($project),
            'Проект создан',
            Response::HTTP_CREATED
        );
    }

    public function update(int $id, UpdateProjectRequest $request): ApiResponse
    {
        $project = $this->projectService->getById($id);

        $this->authorize('update', $project);

        $this->projectService->update($id, $request->validated());

        return new ApiResponse(
            null,
            'Проект обновлен',
            Response::HTTP_NO_CONTENT,
        );
    }

    public function destroy(int $id): ApiResponse
    {
        $project = $this->projectService->getById($id);

        $this->authorize('delete', $project);

        $this->projectService->delete($id);

        return new ApiResponse(
            null,
            'Проект удален',
            Response::HTTP_NO_CONTENT,
        );
    }
}
