<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class TaskApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_tasks_require_authentication(): void
    {
        $this->getJson('/api/tasks')->assertUnauthorized();
        $this->postJson('/api/tasks', ['title' => 'Todo'])->assertUnauthorized();
        $this->getJson('/api/tasks/1')->assertUnauthorized();
        $this->patchJson('/api/tasks/1', ['completed' => true])->assertUnauthorized();
        $this->deleteJson('/api/tasks/1')->assertUnauthorized();
    }

    public function test_owner_can_manage_a_task(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $this->withToken(JWTAuth::fromUser($user));

        $created = $this->postJson('/api/tasks', [
            'title' => 'Todo',
            'description' => 'Details',
            'user_id' => $otherUser->id,
        ])->assertCreated()->assertJsonPath('data.completed', false);

        $id = $created->json('data.id');
        $url = '/api/tasks/'.$id;
        $this->assertDatabaseHas('tasks', ['id' => $id, 'user_id' => $user->id]);
        $this->getJson($url)->assertOk()->assertJsonPath('data.title', 'Todo');

        $this->patchJson($url, ['completed' => true, 'description' => null])
            ->assertOk()
            ->assertJsonPath('data.title', 'Todo')
            ->assertJsonPath('data.description', null)
            ->assertJsonPath('data.completed', true);
        $this->patchJson($url, ['completed' => false])->assertOk()->assertJsonPath('data.completed', false);

        $this->deleteJson($url)->assertNoContent();
        $this->getJson($url)->assertNotFound();
    }

    public function test_task_index_is_paginated_filtered_and_scoped_to_the_owner(): void
    {
        $user = User::factory()->create();
        Task::factory()->count(11)->for($user)->create(['completed' => false]);
        $completed = Task::factory()->for($user)->create([
            'completed' => true,
            'description' => 'Details',
            'long_description' => 'More details',
        ]);
        Task::factory()->for(User::factory())->create(['completed' => true]);
        Task::factory()->create(['completed' => true]);

        $this->withToken(JWTAuth::fromUser($user));

        $this->getJson('/api/tasks')->assertOk()->assertJsonCount(10, 'data')
            ->assertJsonPath('data.0.id', $completed->id)
            ->assertJsonMissingPath('data.0.description')
            ->assertJsonMissingPath('data.0.long_description')
            ->assertJsonPath('meta.total', 12);
        $this->getJson('/api/tasks/'.$completed->id)->assertOk()
            ->assertJsonPath('data.description', 'Details')
            ->assertJsonPath('data.long_description', 'More details');
        $this->getJson('/api/tasks?completed=1')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $completed->id);
        $this->getJson('/api/tasks?completed=0&page=2')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.completed', false)
            ->assertJsonPath('meta.total', 11);
    }

    public function test_other_users_tasks_cannot_be_accessed(): void
    {
        $task = Task::factory()->for(User::factory())->create(['completed' => false]);
        $this->withToken(JWTAuth::fromUser(User::factory()->create()));
        $url = '/api/tasks/'.$task->id;

        $this->getJson($url)->assertNotFound();
        $this->patchJson($url, ['completed' => true])->assertNotFound();
        $this->deleteJson($url)->assertNotFound();
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'completed' => false]);
    }

    public function test_invalid_task_input_returns_validation_errors(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->for($user)->create();
        $this->withToken(JWTAuth::fromUser($user));

        $this->postJson('/api/tasks', ['long_description' => str_repeat('a', 256)])
            ->assertUnprocessable()->assertJsonValidationErrors(['title', 'long_description']);
        $this->patchJson('/api/tasks/'.$task->id, ['title' => null, 'completed' => 'yes'])
            ->assertUnprocessable()->assertJsonValidationErrors(['title', 'completed']);
        $this->getJson('/api/tasks?completed=2')
            ->assertUnprocessable()->assertJsonValidationErrors('completed');
    }
}
