<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use App\Repositories\TaskRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TaskService
{
    public function __construct(private readonly TaskRepository $tasks) {}

    public function paginateForUser(User $user, ?bool $completed, ?string $tag = null): LengthAwarePaginator
    {
        return $this->tasks->paginateForUser($user, $completed, $tag);
    }

    /** @return list<string> */
    public function tagsForUser(User $user): array
    {
        return $this->tasks->tagsForUser($user);
    }

    public function findForUser(User $user, string $id): Task
    {
        return $this->tasks->findForUser($user, $id);
    }

    public function create(User $user, array $attributes): Task
    {
        $task = $this->tasks->makeForUser($user, $attributes);

        if ($task->completed) {
            $task->completed_at = now();
        }

        $this->tasks->save($task);

        return $task;
    }

    public function update(User $user, string $id, array $attributes): Task
    {
        return DB::transaction(function () use ($user, $id, $attributes) {
            $task = $this->tasks->findForUser($user, $id, lockForUpdate: true);

            if ($task->completed && array_key_exists('description', $attributes)) {
                throw ValidationException::withMessages([
                    'description' => '已完成的待辦無法修改描述。',
                ]);
            }

            $task->fill($attributes);

            if ($task->isDirty('completed')) {
                $task->completed_at = $task->completed ? now() : null;
            }

            $this->tasks->save($task);

            return $task;
        });
    }

    public function delete(User $user, string $id): void
    {
        $this->tasks->delete($this->tasks->findForUser($user, $id));
    }
}
