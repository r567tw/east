<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveTaskRequest;
use App\Http\Resources\TaskIndexResource;
use App\Http\Resources\TaskResource;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'completed' => ['sometimes', 'required', 'in:0,1'],
        ]);

        $tasks = $request->user()->tasks();

        if (isset($filters['completed'])) {
            $tasks->where('completed', (bool) $filters['completed']);
        }

        return TaskIndexResource::collection($tasks->latest('id')->paginate(10)->withQueryString());
    }

    public function store(SaveTaskRequest $request)
    {
        $task = $request->user()->tasks()->create($request->validated());

        return (new TaskResource($task))->response()->setStatusCode(201);
    }

    public function show(Request $request, string $task)
    {
        return new TaskResource($request->user()->tasks()->findOrFail($task));
    }

    public function update(SaveTaskRequest $request, string $task)
    {
        $ownedTask = $request->user()->tasks()->findOrFail($task);
        $ownedTask->update($request->validated());

        return new TaskResource($ownedTask);
    }

    public function destroy(Request $request, string $task)
    {
        $request->user()->tasks()->findOrFail($task)->delete();

        return response()->noContent();
    }
}
