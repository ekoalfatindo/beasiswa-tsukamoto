<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\RateLimiter;

class AuthTest extends ApiTestCase
{
    public function test_login_returns_token_and_user_roles(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@tsukamoto.test',
            'password' => 'Admin#12345',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Login berhasil.')
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.email', 'admin@tsukamoto.test')
            ->assertJsonPath('data.user.roles', ['Admin'])
            ->assertJsonStructure([
                'data' => [
                    'token',
                    'expires_at',
                    'user' => ['id', 'name', 'email', 'roles', 'permissions'],
                ],
            ]);

        $this->assertCount(31, $response->json('data.user.permissions'));
    }

    public function test_login_rejects_wrong_password(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@tsukamoto.test',
            'password' => 'salah',
        ]);

        $this->assertErrorEnvelope($response, 422);
        $response->assertJsonPath('message', 'Validasi gagal.')
            ->assertJsonPath('errors.email.0', 'Email atau password salah.');
    }

    public function test_login_validates_required_fields(): void
    {
        $response = $this->postJson('/api/v1/auth/login', []);

        $this->assertErrorEnvelope($response, 422);
        $response->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_login_unknown_email_returns_same_message(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'tidakada@tsukamoto.test',
            'password' => 'Admin#12345',
        ]);

        $this->assertErrorEnvelope($response, 422);
        $response->assertJsonPath('errors.email.0', 'Email atau password salah.');
    }

    public function test_me_requires_authentication(): void
    {
        $response = $this->getJson('/api/v1/auth/me');

        $this->assertErrorEnvelope($response, 401);
    }

    public function test_guest_api_request_without_json_accept_returns_401_json(): void
    {
        $response = $this->get('/api/v1/auth/me', ['Accept' => 'text/html']);

        $this->assertErrorEnvelope($response, 401);
        $response->assertJsonPath(
            'message',
            'Sesi tidak valid atau sudah berakhir. Silakan login kembali.',
        );
    }

    public function test_me_returns_authenticated_user(): void
    {
        $response = $this->actingAsOperator()->getJson('/api/v1/auth/me');

        $response->assertOk()
            ->assertJsonPath('data.email', 'operator@tsukamoto.test')
            ->assertJsonPath('data.roles', ['Operator'])
            ->assertJsonPath('data.permissions', [
                'mahasiswa-list',
                'mahasiswa-create',
                'mahasiswa-edit',
                'beasiswa-list',
                'beasiswa-calculate',
                'report-export',
                'scheme-list',
                'application-list',
                'verification-verify',
            ]);
    }

    public function test_logout_revokes_current_token(): void
    {
        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'operator@tsukamoto.test',
            'password' => 'Operator#12345',
        ])->assertOk();

        $token = $login->json('data.token');

        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Logout berhasil.');

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);

        $this->assertSame(0, $this->operator()->tokens()->count());
    }

    public function test_login_is_throttled_after_five_attempts(): void
    {
        RateLimiter::clear('admin@tsukamoto.test|127.0.0.1');

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => 'admin@tsukamoto.test',
                'password' => 'salah',
            ])->assertStatus(422);
        }

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@tsukamoto.test',
            'password' => 'salah',
        ]);

        $this->assertErrorEnvelope($response, 429);
        $response->assertJsonPath(
            'message',
            'Terlalu banyak percobaan. Silakan coba lagi beberapa saat lagi.',
        );
    }
}
