<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexTaskRequest;
use App\Http\Requests\SaveTaskRequest;
use App\Http\Resources\TaskIndexResource;
use App\Http\Resources\TaskResource;
use App\Services\TaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class TaskController extends Controller
{
    public function __construct(private readonly TaskService $service) {}

    public function index(IndexTaskRequest $request): AnonymousResourceCollection
    {
        $user = $request->user();
        $tasks = $this->service->paginateForUser($user, $request->completedFilter(), $request->tagFilter());

        return TaskIndexResource::collection($tasks->withQueryString())->additional([
            'meta' => ['tags' => $this->service->tagsForUser($user)],
        ]);
    }

    public function store(SaveTaskRequest $request): JsonResponse
    {
        $task = $this->service->create($request->user(), $request->validated());

        return (new TaskResource($task))->response()->setStatusCode(201);
    }

    public function show(Request $request, string $task): TaskResource
    {
        return new TaskResource($this->service->findForUser($request->user(), $task));
    }

    public function update(SaveTaskRequest $request, string $task): TaskResource
    {
        return new TaskResource($this->service->update($request->user(), $task, $request->validated()));
    }

    public function destroy(Request $request, string $task): Response
    {
        $this->service->delete($request->user(), $task);

        return response()->noContent();
    }
}
