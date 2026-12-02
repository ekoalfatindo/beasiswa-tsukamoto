<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Hash;

class ChangePasswordTest extends ApiTestCase
{
    public function test_user_can_change_own_password(): void
    {
        $user = $this->admin();
        $token = $user->createToken('spa')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/v1/auth/change-password', [
            'current_password' => 'Admin#12345',
            'password' => 'SandiBaru#2026',
            'password_confirmation' => 'SandiBaru#2026',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Kata sandi berhasil diperbarui. Sesi lain telah diakhiri.');

        $fresh = $user->fresh();
        $this->assertTrue(Hash::check('SandiBaru#2026', $fresh->password));
        $this->assertFalse(Hash::check('Admin#12345', $fresh->password));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.password_changed',
            'user_id' => $user->id,
        ]);

        // Sesi yang dipakai untuk mengubah kata sandi tetap dapat digunakan.
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk();
    }

    public function test_other_sessions_are_revoked_when_password_changes(): void
    {
        $user = $this->admin();
        $current = $user->createToken('spa')->plainTextToken;
        $other = $user->createToken('tablet')->plainTextToken;

        $this->withToken($current)->postJson('/api/v1/auth/change-password', [
            'current_password' => 'Admin#12345',
            'password' => 'SandiBaru#2026',
            'password_confirmation' => 'SandiBaru#2026',
        ])->assertOk();

        $this->assertSame(1, $user->tokens()->count());

        $this->app['auth']->forgetGuards();

        $this->withToken($other)->getJson('/api/v1/auth/me')->assertStatus(401);
        $this->withToken($current)->getJson('/api/v1/auth/me')->assertOk();
    }

    public function test_wrong_current_password_is_rejected(): void
    {
        $user = $this->admin();
        $token = $user->createToken('spa')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/v1/auth/change-password', [
            'current_password' => 'Salah#12345',
            'password' => 'SandiBaru#2026',
            'password_confirmation' => 'SandiBaru#2026',
        ]);

        $this->assertErrorEnvelope($response, 422);
        $response->assertJsonPath('errors.current_password.0', 'Kata sandi saat ini tidak sesuai.');

        $this->assertTrue(Hash::check('Admin#12345', $user->fresh()->password));
    }

    public function test_new_password_must_be_different_and_strong(): void
    {
        $user = $this->admin();
        $token = $user->createToken('spa')->plainTextToken;

        $same = $this->withToken($token)->postJson('/api/v1/auth/change-password', [
            'current_password' => 'Admin#12345',
            'password' => 'Admin#12345',
            'password_confirmation' => 'Admin#12345',
        ]);

        $this->assertErrorEnvelope($same, 422);
        $same->assertJsonPath('errors.password.0', 'Kata sandi baru harus berbeda dari kata sandi saat ini.');

        $mismatch = $this->withToken($token)->postJson('/api/v1/auth/change-password', [
            'current_password' => 'Admin#12345',
            'password' => 'SandiBaru#2026',
            'password_confirmation' => 'SandiLain#2026',
        ]);

        $this->assertErrorEnvelope($mismatch, 422);
        $mismatch->assertJsonPath('errors.password.0', 'Konfirmasi kata sandi tidak cocok.');

        $weak = $this->withToken($token)->postJson('/api/v1/auth/change-password', [
            'current_password' => 'Admin#12345',
            'password' => 'pendek',
            'password_confirmation' => 'pendek',
        ]);

        $this->assertErrorEnvelope($weak, 422);
        $weak->assertJsonValidationErrors(['password']);

        $this->assertTrue(Hash::check('Admin#12345', $user->fresh()->password));
    }

    public function test_guest_cannot_change_password(): void
    {
        $response = $this->postJson('/api/v1/auth/change-password', [
            'current_password' => 'Admin#12345',
            'password' => 'SandiBaru#2026',
            'password_confirmation' => 'SandiBaru#2026',
        ]);

        $this->assertErrorEnvelope($response, 401);
    }

    public function test_change_password_is_rate_limited(): void
    {
        $user = $this->admin();
        $token = $user->createToken('spa')->plainTextToken;

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->withToken($token)->postJson('/api/v1/auth/change-password', [
                'current_password' => 'Salah#12345',
                'password' => 'SandiBaru#2026',
                'password_confirmation' => 'SandiBaru#2026',
            ])->assertStatus(422);
        }

        $this->withToken($token)->postJson('/api/v1/auth/change-password', [
            'current_password' => 'Salah#12345',
            'password' => 'SandiBaru#2026',
            'password_confirmation' => 'SandiBaru#2026',
        ])->assertStatus(429);
    }
}
