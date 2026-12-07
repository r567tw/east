<?php

namespace Tests\Feature;

use App\Models\ShortUrl;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class ShortURLTest extends TestCase
{
    use RefreshDatabase;

    public function test_short_domain_root_redirects_to_the_short_link_manager(): void
    {
        $this->get('https://s.r567tw.cc/')
            ->assertRedirect('https://project.r567tw.cc');
    }

    public function test_shorturl_index_returns_a_successful_response(): void
    {
        $user = User::factory()->create();
        $response = $this->withToken(JWTAuth::fromUser($user))->getJson('/api/short-url');
        $response->assertStatus(200);
    }

    public function test_shorturl_success_redirect_response(): void
    {
        ShortUrl::factory()->create([
            'short' => 'abc123',
            'url' => 'https://example.com',
        ]);

        $response = $this->get('https://s.r567tw.cc/abc123');
        $response->assertStatus(302);
        $response->assertRedirect('https://example.com');

        $this->get('https://project.r567tw.cc/s/abc123')->assertNotFound();
    }

    public function test_shorturl_error_redirect_expired_response(): void
    {
        $result = ShortUrl::factory()->create([
            'url' => 'https://example.com',
            'expires_at' => now()->subDays(1),
        ]);

        $response = $this->get('https://s.r567tw.cc/'.$result->short);
        $response->assertStatus(410);
    }

    public function test_shorturl_error_redirect_not_found_response(): void
    {
        $response = $this->get('https://s.r567tw.cc/nonexistent');
        $response->assertStatus(404);
    }
}
