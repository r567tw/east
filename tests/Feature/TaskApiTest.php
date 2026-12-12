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

        $createdAt = Task::findOrFail($id)->created_at;
        $this->travelTo($createdAt->copy()->addSeconds(95));

        $this->patchJson($url, ['description' => null])
            ->assertOk()
            ->assertJsonPath('data.description', null);
        $this->patchJson($url, ['description' => 'Updated'])
            ->assertOk()
            ->assertJsonPath('data.description', 'Updated');

        $this->patchJson($url, ['completed' => true])
            ->assertOk()
            ->assertJsonPath('data.title', 'Todo')
            ->assertJsonPath('data.description', 'Updated')
            ->assertJsonPath('data.completed', true)
            ->assertJsonPath('data.completion_duration_seconds', 95);

        $this->travel(5)->minutes();
        $this->patchJson($url, ['description' => 'Replaced'])
            ->assertUnprocessable()->assertJsonValidationErrors('description');
        $this->patchJson($url, ['description' => null])
            ->assertUnprocessable()->assertJsonValidationErrors('description');
        $this->patchJson($url, ['completed' => false, 'description' => 'Reopened'])
            ->assertUnprocessable()->assertJsonValidationErrors('description');
        $this->getJson($url)->assertOk()
            ->assertJsonPath('data.description', 'Updated')
            ->assertJsonPath('data.completed', true)
            ->assertJsonPath('data.completion_duration_seconds', 95);
        $this->patchJson($url, ['completed' => true])
            ->assertOk()->assertJsonPath('data.completion_duration_seconds', 95);
        $this->getJson('/api/tasks')
            ->assertOk()->assertJsonPath('data.0.completion_duration_seconds', 95);
        $this->patchJson($url, ['completed' => false])->assertOk()->assertJsonPath('data.completed', false)
            ->assertJsonPath('data.completed_at', null)
            ->assertJsonPath('data.completion_duration_seconds', null);

        $this->deleteJson($url)->assertNoContent();
        $this->getJson($url)->assertNotFound();
    }

    public function test_task_tag_can_be_created_updated_and_cleared(): void
    {
        $this->withToken(JWTAuth::fromUser(User::factory()->create()));

        $untagged = $this->postJson('/api/tasks', ['title' => 'Todo'])
            ->assertCreated()
            ->assertJsonPath('data.tag', null);
        $tagged = $this->postJson('/api/tasks', ['title' => 'Buy milk', 'tag' => 'Shopping'])
            ->assertCreated()
            ->assertJsonPath('data.tag', 'Shopping');
        $id = $tagged->json('data.id');
        $url = '/api/tasks/'.$id;

        $this->getJson('/api/tasks')->assertOk()
            ->assertJsonPath('data.0.id', $id)
            ->assertJsonPath('data.0.tag', 'Shopping')
            ->assertJsonPath('data.1.id', $untagged->json('data.id'))
            ->assertJsonPath('data.1.tag', null);
        $this->getJson($url)->assertOk()->assertJsonPath('data.tag', 'Shopping');

        $this->patchJson($url, ['tag' => 'Errands'])
            ->assertOk()->assertJsonPath('data.tag', 'Errands');
        $this->putJson($url, ['title' => 'Buy oat milk'])
            ->assertOk()->assertJsonPath('data.tag', 'Errands');
        $this->patchJson($url, ['tag' => null])
            ->assertOk()->assertJsonPath('data.tag', null);
        $this->assertDatabaseHas('tasks', ['id' => $id, 'tag' => null]);
    }

    public function test_task_index_filters_by_tag_and_completion_for_the_owner(): void
    {
        $user = User::factory()->create();
        $shopping = Task::factory()->for($user)->create(['tag' => '購物', 'completed' => false]);
        $untagged = Task::factory()->for($user)->create(['tag' => null, 'completed' => false]);
        Task::factory()->for($user)->create(['tag' => '購物', 'completed' => true]);
        Task::factory()->for(User::factory())->create(['tag' => 'Private', 'completed' => false]);
        $this->withToken(JWTAuth::fromUser($user));

        $this->getJson('/api/tasks?completed=0&tag='.rawurlencode('購物'))
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('meta.tags', ['購物'])
            ->assertJsonPath('data.0.id', $shopping->id);

        $this->getJson('/api/tasks?tag=')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $untagged->id);

        $this->getJson('/api/tasks?tag[]=購物')
            ->assertUnprocessable()->assertJsonValidationErrors('tag');
    }

    public function test_task_index_is_paginated_filtered_and_scoped_to_the_owner(): void
    {
        $user = User::factory()->create();
        Task::factory()->count(11)->for($user)->create(['completed' => false]);
        $completed = Task::factory()->for($user)->create([
            'completed' => true,
            'description' => 'Details',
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
            ->assertJsonMissingPath('data.long_description');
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

        $this->postJson('/api/tasks', ['description' => str_repeat('a', 256), 'tag' => str_repeat('a', 256)])
            ->assertUnprocessable()->assertJsonValidationErrors(['title', 'description', 'tag']);
        $this->patchJson('/api/tasks/'.$task->id, ['title' => null, 'completed' => 'yes', 'tag' => ['Shopping']])
            ->assertUnprocessable()->assertJsonValidationErrors(['title', 'completed', 'tag']);
        $this->getJson('/api/tasks?completed=2')
            ->assertUnprocessable()->assertJsonValidationErrors('completed');
    }
}
