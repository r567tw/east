<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_and_login_and_me_and_logout()
    {
        $user = User::factory()->create();
        // 登入
        $login = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);
        $login->assertStatus(200);
        $token = $login->json('token');
        $this->assertNotEmpty($token);

        // me (需帶 token)
        $me = $this->withHeader('Authorization', "Bearer $token")->postJson('/api/me');
        $me->assertOk()->assertExactJson([
            'email' => $user->email,
            'name' => $user->name
        ]);

        // refresh (需帶 token)
        $refresh = $this->withHeader('Authorization', "Bearer $token")->postJson('/api/refresh');
        $refresh->assertStatus(200);
        $newToken = $refresh->json('token');
        $this->assertNotEmpty($newToken);

        // logout (需帶 token)
        $logout = $this->withHeader('Authorization', "Bearer $newToken")->postJson('/api/logout');
        $logout->assertStatus(200);
    }

    public function test_login_error()
    {
        $user = User::factory()->create();
        // 登入
        $login = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'wrongpassword',
        ]);
        $login->assertStatus(401);
        $login->assertJson(['error' => 'Unauthorized']);
    }

    public function test_login_only_accepts_the_api_guard_and_throttles_requests()
    {
        $credentials = ['email' => 'test@example.com', 'password' => 'password'];

        $this->postJson('/api/login', $credentials + ['login_type' => 'web'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('login_type');

        for ($attempt = 0; $attempt < 9; $attempt++) {
            $this->postJson('/api/login', $credentials)->assertUnauthorized();
        }

        $this->postJson('/api/login', $credentials)->assertTooManyRequests();
    }
}
