<?php

namespace Tests\Feature;

use App\Models\ShortUrl;
use App\Models\User;
use App\Repositories\ShortUrlRepository;
use App\Services\ShortUrlService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class ShortUrlApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_bookmarks_only_lists_the_owners_active_titled_links(): void
    {
        $this->getJson('/api/bookmarks')->assertUnauthorized();

        $user = User::factory()->create();
        $bookmark = ShortUrl::factory()->create(['user_id' => $user->id, 'title' => 'Bookmark']);
        ShortUrl::factory()->create(['user_id' => $user->id, 'title' => null]);
        ShortUrl::factory()->create(['user_id' => $user->id, 'title' => '   ']);
        ShortUrl::factory()->create(['user_id' => $user->id, 'title' => 'Expired', 'expires_at' => now()->subDay()]);
        ShortUrl::factory()->create(['title' => 'Another owner']);

        $this->withToken(JWTAuth::fromUser($user))
            ->getJson('/api/bookmarks')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $bookmark->id);

        $this->getJson('/api/short-url')->assertOk()->assertJsonPath('meta.total', 3);
    }

    public function test_owner_can_update_only_the_short_url_title_and_expiration(): void
    {
        $user = User::factory()->create();
        $shortUrl = ShortUrl::factory()->create([
            'user_id' => $user->id,
            'expires_at' => now()->addDay(),
            'visit_count' => 0,
        ]);
        $endpoint = '/api/short-url/'.$shortUrl->id;
        $this->withToken(JWTAuth::fromUser($user));

        $this->patchJson($endpoint, [
            'title' => '活動首頁',
            'url' => 'https://example.com/replacement',
            'code' => 'replacement',
            'short' => 'replacement',
            'user_id' => User::factory()->create()->id,
            'visit_count' => 999,
        ])->assertOk()
            ->assertJsonPath('data.title', '活動首頁')
            ->assertJsonPath('data.expires_at', $shortUrl->expires_at->toJSON());

        $this->patchJson($endpoint, ['expires_at' => null])
            ->assertOk()
            ->assertJsonPath('data.title', '活動首頁')
            ->assertJsonPath('data.expires_at', null);

        $expiresAt = now()->addWeek()->utc();
        $this->patchJson($endpoint, ['title' => null, 'expires_at' => $expiresAt->toIso8601String()])
            ->assertOk()
            ->assertJsonPath('data.title', null)
            ->assertJsonPath('data.expires_at', $expiresAt->copy()->startOfSecond()->toJSON());

        $this->assertDatabaseHas('short_urls', [
            'id' => $shortUrl->id,
            'title' => null,
            'expires_at' => $expiresAt->setTimezone(config('app.timezone'))->toDateTimeString(),
            'url' => $shortUrl->url,
            'short' => $shortUrl->short,
            'user_id' => $user->id,
            'visit_count' => 0,
        ]);
    }

    public function test_short_url_update_requires_ownership(): void
    {
        $shortUrl = ShortUrl::factory()->create(['title' => 'Original']);
        $endpoint = '/api/short-url/'.$shortUrl->id;

        $this->patchJson($endpoint, ['title' => 'Replacement'])->assertUnauthorized();

        $this->withToken(JWTAuth::fromUser(User::factory()->create()));
        $this->patchJson($endpoint, ['title' => 'Replacement'])->assertForbidden();
        $this->patchJson('/api/short-url/'.($shortUrl->id + 1), ['title' => 'Replacement'])
            ->assertNotFound();

        $this->assertDatabaseHas('short_urls', ['id' => $shortUrl->id, 'title' => 'Original']);
    }

    public function test_short_url_update_rejects_invalid_title_and_expiration(): void
    {
        $user = User::factory()->create();
        $shortUrl = ShortUrl::factory()->create(['user_id' => $user->id, 'title' => 'Original']);
        $this->withToken(JWTAuth::fromUser($user))
            ->patchJson('/api/short-url/'.$shortUrl->id, [
                'title' => str_repeat('a', 256),
                'expires_at' => now()->subDay()->toIso8601String(),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'expires_at']);

        $this->assertDatabaseHas('short_urls', ['id' => $shortUrl->id, 'title' => 'Original']);
    }

    public function test_short_url_destroy_requires_authentication()
    {
        $shortUrl = ShortUrl::factory()->create(['short' => 'abc123']);

        $this->deleteJson('/api/short-url/'.$shortUrl->id)->assertUnauthorized();
        $this->assertModelExists($shortUrl);
    }

    public function test_short_url_destroy_deletes_the_owners_short_url()
    {
        $user = User::factory()->create();
        $shortUrl = ShortUrl::factory()->create(['short' => 'abc123', 'user_id' => $user->id]);

        $this->withToken(JWTAuth::fromUser($user))
            ->deleteJson('/api/short-url/'.$shortUrl->id)
            ->assertOk()
            ->assertExactJson(['message' => 'Short URL deleted successfully.']);

        $this->assertModelMissing($shortUrl);
        $this->get('https://s.r567tw.cc/abc123')->assertNotFound();
    }

    public function test_short_url_destroy_rejects_short_urls_the_user_does_not_own()
    {
        $user = User::factory()->create();
        $otherUsersUrl = ShortUrl::factory()->create(['short' => 'abc123']);

        $this->withToken(JWTAuth::fromUser($user));

        $this->deleteJson('/api/short-url/'.$otherUsersUrl->id, ['user_id' => $otherUsersUrl->user_id])
            ->assertForbidden();
        $this->deleteJson('/api/short-url/'.($otherUsersUrl->id + 1))->assertNotFound();

        $this->assertModelExists($otherUsersUrl);
    }

    public function test_short_url_index_unauthorized()
    {
        $response = $this->getJson('/api/short-url');
        $response->assertStatus(401);
    }

    public function test_short_url_index_authorized()
    {
        $user = User::factory()->create();
        $shortUrl = ShortUrl::factory()->create(['user_id' => $user->id]);
        ShortUrl::factory()->create();
        ShortUrl::factory()->create(['user_id' => $user->id, 'expires_at' => now()->subDay()]);
        $token = JWTAuth::fromUser($user);
        $response = $this->withHeader('Authorization', "Bearer $token")->getJson('/api/short-url');
        $response->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $shortUrl->id)
            ->assertJsonPath('data.0.expires_at', $shortUrl->expires_at->toJSON())
            ->assertJsonPath('data.0.visit_count', 0);
    }

    public function test_short_url_store_unauthorized()
    {
        $response = $this->postJson('/api/short-url', [
            'url' => 'https://example.com',
        ]);
        $response->assertStatus(401);
    }

    public function test_short_url_store_authorized()
    {
        $user = User::factory()->create();
        $token = JWTAuth::fromUser($user);
        $response = $this->withHeader('Authorization', "Bearer $token")->postJson('/api/short-url', [
            'url' => 'https://example.com',
        ]);
        $response->assertCreated()->assertExactJson(['message' => 'Short URL Created successfully.']);
        $this->assertDatabaseHas('short_urls', [
            'url' => 'https://example.com',
        ]);
    }

    public function test_short_url_title_is_optional_and_returned_in_the_list(): void
    {
        $this->withToken(JWTAuth::fromUser(User::factory()->create()));

        $this->postJson('/api/short-url', [
            'url' => 'https://example.com/event',
            'title' => '活動首頁',
        ])->assertCreated();
        $this->postJson('/api/short-url', [
            'url' => 'https://example.com/no-title',
            'title' => null,
        ])->assertCreated();
        $this->postJson('/api/short-url', [
            'url' => 'https://example.com/omitted-title',
        ])->assertCreated();

        $this->getJson('/api/short-url')->assertOk()
            ->assertJsonPath('data.0.url', 'https://example.com/omitted-title')
            ->assertJsonPath('data.0.title', null)
            ->assertJsonPath('data.1.url', 'https://example.com/no-title')
            ->assertJsonPath('data.1.title', null)
            ->assertJsonPath('data.2.url', 'https://example.com/event')
            ->assertJsonPath('data.2.title', '活動首頁');
    }

    public function test_short_url_store_rejects_invalid_titles(): void
    {
        $this->withToken(JWTAuth::fromUser(User::factory()->create()));

        foreach ([str_repeat('a', 256), ['活動首頁']] as $title) {
            $this->postJson('/api/short-url', [
                'url' => 'https://example.com',
                'title' => $title,
            ])->assertUnprocessable()->assertJsonValidationErrors('title');
        }
    }

    public function test_short_url_store_has_expires_at_authorized()
    {
        $user = User::factory()->create();
        $token = JWTAuth::fromUser($user);
        $expiresAt = now()->addDays(7)->setTimezone('Asia/Taipei');
        $response = $this->withHeader('Authorization', "Bearer $token")->postJson('/api/short-url', [
            'url' => 'https://example.com',
            'expires_at' => $expiresAt->toIso8601String(),
        ]);
        $response->assertStatus(201);
        $this->assertDatabaseHas('short_urls', [
            'url' => 'https://example.com',
            'expires_at' => $expiresAt->setTimezone(config('app.timezone'))->toDateTimeString(),
        ]);
    }

    public function test_permanent_short_url_survives_cleanup_and_remains_usable(): void
    {
        $user = User::factory()->create();
        $this->withToken(JWTAuth::fromUser($user))
            ->postJson('/api/short-url', [
                'url' => 'https://example.com',
                'code' => 'always',
                'expires_at' => null,
            ])
            ->assertCreated();

        $this->artisan('app:clean-short-url')->assertSuccessful();

        $this->assertDatabaseHas('short_urls', ['short' => 'always', 'expires_at' => null]);
        $this->getJson('/api/short-url')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.short', 'always')
            ->assertJsonPath('data.0.expires_at', null);
        $this->get('https://s.r567tw.cc/always')->assertRedirect('https://example.com');
    }

    public function test_short_url_store_has_custom_code_authorized()
    {
        $user = User::factory()->create();
        $this->withToken(JWTAuth::fromUser($user));

        foreach (['0', str_repeat('Ab-1', 8)] as $code) {
            $this->postJson('/api/short-url', [
                'url' => 'https://example.com',
                'code' => $code,
            ])->assertCreated();

            $this->assertDatabaseHas('short_urls', ['short' => $code]);
            $this->get('https://s.r567tw.cc/'.$code)->assertRedirect('https://example.com');
        }
    }

    public function test_short_url_store_rejects_invalid_custom_codes(): void
    {
        $user = User::factory()->create();
        $this->withToken(JWTAuth::fromUser($user));

        foreach ([str_repeat('a', 33), 'a_b', 'a/b', 'a b', '短碼'] as $code) {
            $this->postJson('/api/short-url', [
                'url' => 'https://example.com',
                'code' => $code,
            ])->assertUnprocessable()->assertJsonValidationErrors('code');
        }
    }

    public function test_short_url_store_code_regenerate_authorized()
    {
        // 1. 先建立一筆已存在的 short code
        ShortUrl::factory()->create([
            'short' => 'ABC12345',
            'expires_at' => null,
        ]);

        // 2. 讓產生器先回傳已存在的短碼，再回傳新短碼
        $serviceMock = \Mockery::mock(ShortUrlService::class, [$this->app->make(ShortUrlRepository::class)])->makePartial();
        $serviceMock->shouldReceive('generateCode')->andReturn('ABC12345', 'ZZZZZZZZ');
        $this->app->instance(ShortUrlService::class, $serviceMock);

        $user = User::factory()->create();
        $token = JWTAuth::fromUser($user);
        $response = $this->withHeader('Authorization', "Bearer $token")->postJson('/api/short-url', [
            'url' => 'https://example.com',
        ]);
        $response->assertStatus(201);
        $this->assertDatabaseHas('short_urls', ['short' => 'ZZZZZZZZ', 'user_id' => $user->id]);
    }
}
