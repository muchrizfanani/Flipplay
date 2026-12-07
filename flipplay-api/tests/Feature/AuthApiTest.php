<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_returns_a_jwt_and_never_accepts_a_self_assigned_role(): void
    {
        $this->postJson('/api/register', [
            'name' => 'New Member',
            'email' => 'member@example.test',
            'password' => 'password-123',
            'password_confirmation' => 'password-123',
            'role' => 'creator',
        ])->assertCreated()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.role', 'user')
            ->assertJsonStructure(['access_token', 'expires_in', 'user' => ['id', 'name', 'email', 'role']]);
    }

    public function test_login_me_and_logout_use_a_bearer_token(): void
    {
        $user = User::factory()->create([
            'email' => 'member@example.test',
            'password' => 'password-123',
        ]);

        $login = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password-123',
        ])->assertOk()
            ->assertJsonPath('user.id', $user->id);

        $headers = ['Authorization' => 'Bearer '.$login->json('access_token')];

        $this->getJson('/api/me', $headers)
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);

        $this->postJson('/api/logout', [], $headers)
            ->assertOk()
            ->assertJsonPath('message', 'Logged out successfully.');

        $this->getJson('/api/me', $headers)->assertUnauthorized();
    }

    public function test_login_rejects_invalid_credentials_and_protected_routes_reject_missing_tokens(): void
    {
        User::factory()->create(['email' => 'member@example.test']);

        $this->postJson('/api/login', [
            'email' => 'member@example.test',
            'password' => 'incorrect',
        ])->assertUnauthorized();

        $this->getJson('/api/me')->assertUnauthorized();
        $this->getJson('/api/me', ['Authorization' => 'Bearer invalid-token'])->assertUnauthorized();
        $this->getJson('/api/users')->assertUnauthorized();
    }

    public function test_cors_preflight_allows_configured_frontend_origin_and_authorization_header(): void
    {
        $this->call('OPTIONS', '/api/me', [], [], [], [
            'HTTP_ORIGIN' => 'http://localhost:5500',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization,content-type',
        ])->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5500')
            ->assertHeader('Access-Control-Allow-Headers');
    }
}
