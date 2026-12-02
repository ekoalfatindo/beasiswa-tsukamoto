<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;

class PasswordResetTest extends ApiTestCase
{
    private const GENERIC_MESSAGE = 'Jika email tersebut terdaftar, tautan reset kata sandi telah dikirim. Silakan periksa kotak masuk Anda.';

    public function test_forgot_password_sends_link_to_registered_email(): void
    {
        Notification::fake();

        $response = $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'admin@tsukamoto.test',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', self::GENERIC_MESSAGE);

        Notification::assertSentTo($this->admin(), ResetPasswordNotification::class);
    }

    public function test_forgot_password_does_not_reveal_unregistered_email(): void
    {
        Notification::fake();

        $unknown = $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'tidakada@tsukamoto.test',
        ]);

        $unknown->assertOk()
            ->assertJsonPath('message', self::GENERIC_MESSAGE);

        Notification::assertNothingSent();
    }

    public function test_forgot_password_validates_email(): void
    {
        $response = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'bukan-email']);

        $this->assertErrorEnvelope($response, 422);
        $response->assertJsonPath('errors.email.0', 'Format email tidak valid.');
    }

    public function test_forgot_password_is_rate_limited(): void
    {
        Notification::fake();
        RateLimiter::clear('admin@tsukamoto.test|127.0.0.1');

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson('/api/v1/auth/forgot-password', [
                'email' => 'admin@tsukamoto.test',
            ])->assertOk();
        }

        $response = $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'admin@tsukamoto.test',
        ]);

        $this->assertErrorEnvelope($response, 429);
    }

    public function test_reset_password_with_valid_token_and_single_use(): void
    {
        $token = $this->requestResetToken();

        $response = $this->postJson('/api/v1/auth/reset-password', [
            'email' => 'admin@tsukamoto.test',
            'token' => $token,
            'password' => 'Baru#12345',
            'password_confirmation' => 'Baru#12345',
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Kata sandi berhasil diubah. Silakan masuk dengan kata sandi baru Anda.');

        $admin = $this->admin();
        $this->assertTrue(Hash::check('Baru#12345', $admin->password));
        $this->assertNotSame('Baru#12345', $admin->password);

        // Token yang sama tidak boleh dipakai dua kali.
        $replay = $this->postJson('/api/v1/auth/reset-password', [
            'email' => 'admin@tsukamoto.test',
            'token' => $token,
            'password' => 'Lain#12345',
            'password_confirmation' => 'Lain#12345',
        ]);

        $this->assertErrorEnvelope($replay, 422);

        // Pengguna dapat login dengan kata sandi baru.
        $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@tsukamoto.test',
            'password' => 'Baru#12345',
        ])->assertOk();
    }

    public function test_reset_password_rejects_invalid_token(): void
    {
        $response = $this->postJson('/api/v1/auth/reset-password', [
            'email' => 'admin@tsukamoto.test',
            'token' => 'token-palsu',
            'password' => 'Baru#12345',
            'password_confirmation' => 'Baru#12345',
        ]);

        $this->assertErrorEnvelope($response, 422);
        $response->assertJsonPath(
            'errors.token.0',
            'Tautan reset kata sandi tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.',
        );
    }

    public function test_reset_password_rejects_expired_token(): void
    {
        $token = $this->requestResetToken();

        $this->travel(61)->minutes();

        $response = $this->postJson('/api/v1/auth/reset-password', [
            'email' => 'admin@tsukamoto.test',
            'token' => $token,
            'password' => 'Baru#12345',
            'password_confirmation' => 'Baru#12345',
        ]);

        $this->assertErrorEnvelope($response, 422);
        $this->assertTrue(Hash::check('Admin#12345', $this->admin()->password));
    }

    public function test_reset_password_requires_confirmation_and_strong_password(): void
    {
        $token = $this->requestResetToken();

        $response = $this->postJson('/api/v1/auth/reset-password', [
            'email' => 'admin@tsukamoto.test',
            'token' => $token,
            'password' => 'pendek',
            'password_confirmation' => 'berbeda',
        ]);

        $this->assertErrorEnvelope($response, 422);
        $response->assertJsonValidationErrors(['password']);
    }

    public function test_reset_password_revokes_existing_tokens(): void
    {
        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@tsukamoto.test',
            'password' => 'Admin#12345',
        ])->assertOk();

        $token = $this->requestResetToken();

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => 'admin@tsukamoto.test',
            'token' => $token,
            'password' => 'Baru#12345',
            'password_confirmation' => 'Baru#12345',
        ])->assertOk();

        $this->assertSame(0, User::query()->whereKey($this->admin()->id)->firstOrFail()->tokens()->count());

        $this->app['auth']->forgetGuards();

        $this->withToken($login->json('data.token'))
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);
    }

    private function requestResetToken(): string
    {
        Notification::fake();

        $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'admin@tsukamoto.test',
        ])->assertOk();

        $notification = Notification::sent(
            $this->admin(),
            ResetPasswordNotification::class,
        )->first();

        $this->assertNotNull($notification);

        return $notification->token;
    }
}
