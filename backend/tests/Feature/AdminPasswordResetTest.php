<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AdminPasswordResetTest extends ApiTestCase
{
    public function test_admin_can_reset_another_user_password(): void
    {
        $target = User::factory()->create(['password' => 'Lama#12345']);
        $target->assignRole('Operator');
        $target->createToken('spa');

        $response = $this->actingAsAdmin()->postJson("/api/v1/users/{$target->id}/reset-password", [
            'confirm_email' => $target->email,
            'password' => 'Baru#12345',
            'password_confirmation' => 'Baru#12345',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.id', $target->id)
            ->assertJsonPath('data.email', $target->email);

        $target->refresh();

        $this->assertTrue(Hash::check('Baru#12345', $target->password));
        $this->assertNotSame('Baru#12345', $target->password);

        // Sesi lama akun target dicabut agar password baru wajib dipakai.
        $this->assertSame(0, $target->tokens()->count());
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.password_reset',
            'entity_id' => $target->id,
        ]);
    }

    public function test_non_admin_cannot_reset_user_password(): void
    {
        $target = User::factory()->create();

        $response = $this->actingAsOperator()->postJson("/api/v1/users/{$target->id}/reset-password", [
            'confirm_email' => $target->email,
            'password' => 'Baru#12345',
            'password_confirmation' => 'Baru#12345',
        ]);

        $this->assertErrorEnvelope($response, 403);
        $this->assertTrue(Hash::check('password', $target->fresh()->password));
    }

    public function test_user_with_edit_permission_but_without_reset_permission_is_rejected(): void
    {
        $actor = $this->userWithPermissions(['user-list', 'user-edit']);
        $target = User::factory()->create();

        $response = $this->actingAs($actor, 'sanctum')
            ->postJson("/api/v1/users/{$target->id}/reset-password", [
                'confirm_email' => $target->email,
                'password' => 'Baru#12345',
                'password_confirmation' => 'Baru#12345',
            ]);

        $this->assertErrorEnvelope($response, 403);
    }

    public function test_reset_requires_authentication(): void
    {
        $target = User::factory()->create();

        $response = $this->postJson("/api/v1/users/{$target->id}/reset-password", [
            'confirm_email' => $target->email,
            'password' => 'Baru#12345',
            'password_confirmation' => 'Baru#12345',
        ]);

        $this->assertErrorEnvelope($response, 401);
    }

    public function test_confirm_email_must_match_selected_account(): void
    {
        $target = User::factory()->create();
        $other = User::factory()->create();

        $response = $this->actingAsAdmin()->postJson("/api/v1/users/{$target->id}/reset-password", [
            'confirm_email' => $other->email,
            'password' => 'Baru#12345',
            'password_confirmation' => 'Baru#12345',
        ]);

        $this->assertErrorEnvelope($response, 422);
        $response->assertJsonPath(
            'errors.confirm_email.0',
            'Email konfirmasi tidak sesuai dengan akun yang akan direset.',
        );
        $this->assertTrue(Hash::check('password', $target->fresh()->password));
    }

    public function test_new_password_must_be_confirmed_and_strong(): void
    {
        $target = User::factory()->create();

        $response = $this->actingAsAdmin()->postJson("/api/v1/users/{$target->id}/reset-password", [
            'confirm_email' => $target->email,
            'password' => 'pendek',
            'password_confirmation' => 'berbeda',
        ]);

        $this->assertErrorEnvelope($response, 422);
        $response->assertJsonValidationErrors(['password']);
        $this->assertTrue(Hash::check('password', $target->fresh()->password));
    }

    public function test_admin_resetting_own_password_keeps_current_session(): void
    {
        $admin = $this->admin();
        $token = $admin->createToken('spa');

        $this->actingAsAdmin()->postJson("/api/v1/users/{$admin->id}/reset-password", [
            'confirm_email' => $admin->email,
            'password' => 'Baru#12345',
            'password_confirmation' => 'Baru#12345',
        ])->assertOk();

        $this->assertTrue(Hash::check('Baru#12345', $admin->fresh()->password));
        $this->assertNotNull($token->accessToken->fresh());
    }
}
