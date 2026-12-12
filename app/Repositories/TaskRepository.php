<?php

namespace App\Repositories;

use App\Models\Task;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class TaskRepository
{
    public function paginateForUser(User $user, ?bool $completed): LengthAwarePaginator
    {
        $tasks = $user->tasks();

        if ($completed !== null) {
            $tasks->where('completed', $completed);
        }

        return $tasks->latest('id')->paginate(10);
    }

    public function findForUser(User $user, string $id, bool $lockForUpdate = false): Task
    {
        $tasks = $user->tasks();

        if ($lockForUpdate) {
            $tasks->lockForUpdate();
        }

        return $tasks->findOrFail($id);
    }

    public function makeForUser(User $user, array $attributes): Task
    {
        return $user->tasks()->make($attributes);
    }

    public function save(Task $task): void
    {
        $task->save();
    }

    public function delete(Task $task): void
    {
        $task->delete();
    }
}
