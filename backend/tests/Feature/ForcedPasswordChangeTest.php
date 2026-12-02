<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\UserService;
use Illuminate\Support\Facades\Hash;

/**
 * Reset kata sandi ke default (Password123) oleh administrator dan kewajiban
 * mengganti kata sandi pada login berikutnya — termasuk penegakan di backend,
 * bukan hanya menyembunyikan menu di frontend.
 */
class ForcedPasswordChangeTest extends ApiTestCase
{
    public function test_admin_can_reset_single_account_to_default_password(): void
    {
        $target = User::factory()->create(['password' => 'Lama#12345']);
        $target->assignRole('Operator');
        $target->createToken('spa');

        $response = $this->actingAsAdmin()->postJson("/api/v1/users/{$target->id}/reset-default", [
            'confirm_email' => $target->email,
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $target->id)
            ->assertJsonPath('data.must_change_password', true);

        $fresh = $target->fresh();

        $this->assertTrue(Hash::check(UserService::DEFAULT_PASSWORD, $fresh->password));
        $this->assertNotSame(UserService::DEFAULT_PASSWORD, $fresh->password);
        $this->assertFalse(Hash::check('Lama#12345', $fresh->password));
        $this->assertTrue($fresh->must_change_password);

        // Sesi lama dicabut agar kata sandi default tidak dipakai sesi berjalan.
        $this->assertSame(0, $fresh->tokens()->count());

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.password_reset_default',
            'entity_id' => $target->id,
        ]);
    }

    public function test_reset_default_requires_matching_confirmation_email(): void
    {
        $target = User::factory()->create();
        $other = User::factory()->create();

        $response = $this->actingAsAdmin()->postJson("/api/v1/users/{$target->id}/reset-default", [
            'confirm_email' => $other->email,
        ]);

        $this->assertErrorEnvelope($response, 422);
        $response->assertJsonPath(
            'errors.confirm_email.0',
            'Email konfirmasi tidak sesuai dengan akun yang akan direset.',
        );

        $fresh = $target->fresh();
        $this->assertTrue(Hash::check('password', $fresh->password));
        $this->assertFalse($fresh->must_change_password);
    }

    public function test_operator_cannot_reset_accounts_to_default_password(): void
    {
        $target = User::factory()->create();

        $response = $this->actingAsOperator()->postJson("/api/v1/users/{$target->id}/reset-default", [
            'confirm_email' => $target->email,
        ]);

        $this->assertErrorEnvelope($response, 403);
        $this->assertTrue(Hash::check('password', $target->fresh()->password));
    }

    public function test_bulk_reset_resets_every_account_except_the_actor(): void
    {
        $admin = $this->admin();
        $targets = User::factory()->count(3)->create();
        $targets->each(fn (User $user) => $user->createToken('spa'));

        $expected = User::query()->whereKeyNot($admin->getKey())->count();

        $response = $this->actingAsAdmin()->postJson('/api/v1/users/reset-default', [
            'confirmation' => 'RESET',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.accounts_reset', $expected)
            ->assertJsonPath('data.excluded_account', $admin->email);

        foreach ($targets as $target) {
            $fresh = $target->fresh();
            $this->assertTrue(Hash::check(UserService::DEFAULT_PASSWORD, $fresh->password));
            $this->assertTrue($fresh->must_change_password);
            $this->assertSame(0, $fresh->tokens()->count());
        }

        // Akun pelaku tidak ikut direset agar tetap dapat mengelola sistem.
        $this->assertTrue(Hash::check('Admin#12345', $admin->fresh()->password));
        $this->assertFalse($admin->fresh()->must_change_password);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.password_reset_default_bulk',
            'user_id' => $admin->id,
        ]);
    }

    public function test_bulk_reset_requires_literal_reset_confirmation(): void
    {
        $target = User::factory()->create();

        $response = $this->actingAsAdmin()->postJson('/api/v1/users/reset-default', [
            'confirmation' => 'reset',
        ]);

        $this->assertErrorEnvelope($response, 422);
        $this->assertFalse($target->fresh()->must_change_password);
    }

    public function test_flagged_account_is_blocked_from_staff_endpoints(): void
    {
        $user = User::factory()->create([
            'password' => UserService::DEFAULT_PASSWORD,
            'must_change_password' => true,
        ]);
        $user->assignRole('Operator');
        $token = $user->createToken('spa')->plainTextToken;

        $blocked = $this->withToken($token)->getJson('/api/v1/dashboard');

        $blocked->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 'password_change_required');

        $this->withToken($token)->getJson('/api/v1/mahasiswas')
            ->assertStatus(403)
            ->assertJsonPath('code', 'password_change_required');

        // Endpoint autentikasi dasar tetap boleh diakses agar pengguna dapat
        // melihat identitasnya dan mengganti kata sandi.
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk();
    }

    public function test_changing_password_from_default_clears_flag_and_restores_access(): void
    {
        $user = User::factory()->create([
            'email' => 'reset-target@tsukamoto.test',
            'password' => UserService::DEFAULT_PASSWORD,
            'must_change_password' => true,
        ]);
        $user->assignRole('Operator');

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => UserService::DEFAULT_PASSWORD,
        ])->assertOk();

        $this->assertTrue($login->json('data.user.must_change_password'));
        $token = $login->json('data.token');

        $this->withToken($token)->getJson('/api/v1/dashboard')
            ->assertStatus(403)
            ->assertJsonPath('code', 'password_change_required');

        $this->withToken($token)->postJson('/api/v1/auth/change-password', [
            'current_password' => UserService::DEFAULT_PASSWORD,
            'password' => 'Baru#12345',
            'password_confirmation' => 'Baru#12345',
        ])->assertOk();

        $fresh = $user->fresh();
        $this->assertFalse($fresh->must_change_password);
        $this->assertTrue(Hash::check('Baru#12345', $fresh->password));

        $this->withToken($token)->getJson('/api/v1/dashboard')->assertOk();
    }
}
