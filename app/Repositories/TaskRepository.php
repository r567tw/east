<?php

namespace App\Repositories;

use App\Models\Task;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class TaskRepository
{
    public function paginateForUser(User $user, ?bool $completed, ?string $tag = null): LengthAwarePaginator
    {
        $tasks = $user->tasks();

        if ($completed !== null) {
            $tasks->where('completed', $completed);
        }

        if ($tag === '') {
            $tasks->where(fn ($query) => $query->whereNull('tag')->orWhereRaw("TRIM(tag) = ''"));
        } elseif ($tag !== null) {
            $tasks->where('tag', $tag);
        }

        return $tasks->latest('id')->paginate(10);
    }

    /** @return list<string> */
    public function tagsForUser(User $user): array
    {
        return $user->tasks()
            ->whereRaw("TRIM(tag) <> ''")
            ->distinct()
            ->orderBy('tag')
            ->pluck('tag')
            ->all();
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
