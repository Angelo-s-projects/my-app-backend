<?php

namespace Tests\Feature\Authentication;

use App\Models\LoginCode;
use App\Models\User;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    private const LOGOUT_ENDPOINT = '/api/logout';

    private const LOGIN_ENDPOINT = '/api/login';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->createUser();
    }

    private function login(): string
    {
        $code = fake()->numerify('#####');

        LoginCode::factory()
            ->for($this->user)
            ->withCode($code)
            ->create([
                'expires_at' => now()->addMinutes(
                    config('authorization.login_code.expiry_minutes')
                ),
            ]);

        $response = $this->postJson(self::LOGIN_ENDPOINT, [
            'email' => $this->user->email,
            'code' => $code,
        ]);

        $response->assertOk();

        return $response->json('data.token');
    }

    public function test_logout_with_valid_token(): void
    {
        $token = $this->login();

        $response = $this
            ->withToken($token)
            ->postJson(self::LOGOUT_ENDPOINT);

        $response
            ->assertOk()
            ->assertJsonPath('code', 'LOGOUT_SUCCESSFUL');

        $this->assertDatabaseMissing('personal_access_tokens', [
            'token' => hash('sha256', $token),
        ]);
    }

    public function test_logout_without_authentication(): void
    {
        $response = $this->postJson(self::LOGOUT_ENDPOINT);

        $response->assertUnauthorized();
    }

    public function test_logout_revokes_only_current_token(): void
    {
        $token = $this->login();

        $secondToken = $this->user->createToken('second-device');

        $response = $this
            ->withToken($token)
            ->postJson(self::LOGOUT_ENDPOINT);

        $response
            ->assertOk()
            ->assertJsonPath('code', 'LOGOUT_SUCCESSFUL');

        $this->assertDatabaseMissing('personal_access_tokens', [
            'token' => hash('sha256', $token),
        ]);

        $this->assertDatabaseHas('personal_access_tokens', [
            'id' => $secondToken->accessToken->id,
        ]);
    }

    public function test_revoked_token_cannot_access_protected_endpoints(): void
    {
        $token = $this->login();

        $this->withToken($token)
            ->postJson(self::LOGOUT_ENDPOINT)
            ->assertOk();

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/users')
            ->assertUnauthorized();
    }
}
