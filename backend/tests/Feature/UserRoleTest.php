<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class UserRoleTest extends ApiTestCase
{
    public function test_operator_cannot_manage_users_or_roles(): void
    {
        $this->assertErrorEnvelope($this->actingAsOperator()->getJson('/api/v1/users'), 403);
        $this->assertErrorEnvelope($this->actingAsOperator()->getJson('/api/v1/roles'), 403);
        $this->assertErrorEnvelope($this->actingAsOperator()->getJson('/api/v1/permissions'), 403);
    }

    public function test_admin_can_list_users_with_roles(): void
    {
        $response = $this->actingAsAdmin()->getJson('/api/v1/users');

        $response->assertOk()
            ->assertJsonPath('meta.total', 4)
            ->assertJsonPath('data.0.email', 'komite@tsukamoto.test')
            ->assertJsonPath('data.0.roles', ['Komite'])
            ->assertJsonPath('data.1.email', 'verifikator@tsukamoto.test')
            ->assertJsonPath('data.1.roles', ['Verifikator'])
            ->assertJsonStructure([
                'data' => [['id', 'name', 'email', 'roles', 'permissions', 'created_at']],
            ]);
    }

    public function test_user_list_supports_search(): void
    {
        $this->actingAsAdmin()
            ->getJson('/api/v1/users?q=operator')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.email', 'operator@tsukamoto.test');
    }

    public function test_admin_can_create_user_with_roles(): void
    {
        $response = $this->actingAsAdmin()->postJson('/api/v1/users', [
            'name' => 'Komite Tambahan',
            'email' => 'komite.tambahan@tsukamoto.test',
            'password' => 'Komite#12345',
            'password_confirmation' => 'Komite#12345',
            'roles' => ['Komite'],
        ]);

        $response->assertCreated()
            ->assertJsonPath('message', 'Pengguna berhasil ditambahkan.')
            ->assertJsonPath('data.email', 'komite.tambahan@tsukamoto.test')
            ->assertJsonPath('data.roles', ['Komite']);

        $this->assertDatabaseHas('users', ['email' => 'komite.tambahan@tsukamoto.test']);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'komite.tambahan@tsukamoto.test',
            'password' => 'Komite#12345',
        ])->assertOk();
    }

    public function test_create_user_validates_unique_email_password_and_roles(): void
    {
        $duplicate = $this->actingAsAdmin()->postJson('/api/v1/users', [
            'name' => 'Duplikat',
            'email' => 'admin@tsukamoto.test',
            'password' => 'Pendek',
            'roles' => ['TidakAda'],
        ]);

        $this->assertErrorEnvelope($duplicate, 422);
        $duplicate->assertJsonPath('errors.email.0', 'Email sudah terdaftar.')
            ->assertJsonPath('errors.password.0', 'Password minimal 8 karakter.');

        $this->assertSame('Role tidak valid.', $duplicate->json('errors')['roles.0'][0]);

        $missingRoles = $this->actingAsAdmin()->postJson('/api/v1/users', [
            'name' => 'Tanpa Role',
            'email' => 'tanparole@tsukamoto.test',
            'password' => 'TanpaRole#123',
        ]);

        $this->assertErrorEnvelope($missingRoles, 422);
        $missingRoles->assertJsonValidationErrors(['roles']);
    }

    public function test_update_user_without_password_keeps_old_password(): void
    {
        $operator = $this->operator();

        $this->actingAsAdmin()->putJson("/api/v1/users/{$operator->id}", [
            'name' => 'Operator Diperbarui',
            'email' => 'operator@tsukamoto.test',
            'roles' => ['Operator'],
        ])->assertOk()
            ->assertJsonPath('data.name', 'Operator Diperbarui')
            ->assertJsonPath('data.roles', ['Operator']);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'operator@tsukamoto.test',
            'password' => 'Operator#12345',
        ])->assertOk();
    }

    public function test_update_user_replaces_roles(): void
    {
        $operator = $this->operator();

        $this->actingAsAdmin()->putJson("/api/v1/users/{$operator->id}", [
            'name' => $operator->name,
            'email' => $operator->email,
            'roles' => ['Admin'],
        ])->assertOk()
            ->assertJsonPath('data.roles', ['Admin']);
    }

    public function test_admin_cannot_delete_own_account(): void
    {
        $response = $this->actingAsAdmin()->deleteJson('/api/v1/users/'.$this->admin()->id);

        $this->assertErrorEnvelope($response, 422);
        $response->assertJsonPath('errors.user.0', 'Anda tidak dapat menghapus akun sendiri.');
    }

    public function test_last_admin_cannot_be_demoted(): void
    {
        $response = $this->actingAsAdmin()->putJson('/api/v1/users/'.$this->admin()->id, [
            'name' => 'Administrator',
            'email' => 'admin@tsukamoto.test',
            'roles' => ['Operator'],
        ]);

        $this->assertErrorEnvelope($response, 422);
        $response->assertJsonPath('errors.roles.0', 'Admin terakhir harus tetap memiliki role Admin.');
    }

    public function test_last_admin_cannot_be_deleted_by_other_user(): void
    {
        $actor = $this->userWithPermissions(['user-delete']);

        $response = $this->actingAs($actor, 'sanctum')
            ->deleteJson('/api/v1/users/'.$this->admin()->id);

        $this->assertErrorEnvelope($response, 422);
        $response->assertJsonPath('errors.user.0', 'Admin terakhir tidak dapat dihapus.');
        $this->assertDatabaseHas('users', ['email' => 'admin@tsukamoto.test']);
    }

    public function test_admin_can_delete_other_user_and_tokens_are_revoked(): void
    {
        $token = $this->postJson('/api/v1/auth/login', [
            'email' => 'operator@tsukamoto.test',
            'password' => 'Operator#12345',
        ])->json('data.token');

        $operator = $this->operator();

        $this->actingAsAdmin()
            ->deleteJson("/api/v1/users/{$operator->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Pengguna berhasil dihapus.');

        $this->assertDatabaseMissing('users', ['email' => 'operator@tsukamoto.test']);

        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/v1/auth/me')->assertStatus(401);
    }

    public function test_roles_include_user_counts_and_permissions(): void
    {
        $response = $this->actingAsAdmin()->getJson('/api/v1/roles');

        $response->assertOk()
            ->assertJsonPath('data.0.name', 'Admin')
            ->assertJsonPath('data.0.users_count', 1)
            ->assertJsonPath('data.1.name', 'Komite')
            ->assertJsonPath('data.1.users_count', 1)
            ->assertJsonPath('data.2.name', 'Mahasiswa')
            ->assertJsonPath('data.2.users_count', 0)
            ->assertJsonPath('data.3.name', 'Operator')
            ->assertJsonPath('data.3.users_count', 1)
            ->assertJsonPath('data.4.name', 'Verifikator')
            ->assertJsonPath('data.4.users_count', 1);

        $this->assertCount(31, $response->json('data.0.permissions'));
        $this->assertEqualsCanonicalizing(
            // Role mahasiswa hanya untuk portal: melihat skema yang dibuka.
            ['scheme-list'],
            $response->json('data.2.permissions'),
        );
        $this->assertCount(9, $response->json('data.3.permissions'));
    }

    public function test_mahasiswa_role_is_restricted_to_student_portal(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Mahasiswa');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Data mahasiswa & skor global bukan bagian dari portal mahasiswa.
        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/mahasiswas')
            ->assertStatus(403);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/beasiswa-scores')
            ->assertStatus(403);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/mahasiswas', $this->mahasiswaPayload())
            ->assertStatus(403);

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/v1/mahasiswas/'.$this->makeMahasiswa()->id, $this->mahasiswaPayload())
            ->assertStatus(403);

        $this->actingAs($user, 'sanctum')
            ->deleteJson('/api/v1/mahasiswas/'.$this->makeMahasiswa()->id)
            ->assertStatus(403);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/mahasiswas/export')
            ->assertStatus(403);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/beasiswa-scores/recalculate')
            ->assertStatus(403);
    }

    public function test_admin_can_create_update_and_delete_role(): void
    {
        $created = $this->actingAsAdmin()->postJson('/api/v1/roles', [
            'name' => 'Auditor',
            'permissions' => ['beasiswa-list', 'report-export'],
        ]);

        $created->assertCreated()
            ->assertJsonPath('message', 'Role berhasil ditambahkan.')
            ->assertJsonPath('data.name', 'Auditor')
            ->assertJsonPath('data.users_count', 0);

        $this->assertEqualsCanonicalizing(
            ['beasiswa-list', 'report-export'],
            $created->json('data.permissions'),
        );

        $roleId = $created->json('data.id');

        $this->actingAsAdmin()->putJson("/api/v1/roles/{$roleId}", [
            'name' => 'Auditor Baru',
            'permissions' => ['mahasiswa-list'],
        ])->assertOk()
            ->assertJsonPath('data.name', 'Auditor Baru')
            ->assertJsonPath('data.permissions', ['mahasiswa-list']);

        $this->actingAsAdmin()->deleteJson("/api/v1/roles/{$roleId}")
            ->assertOk()
            ->assertJsonPath('message', 'Role berhasil dihapus.');

        $this->assertDatabaseMissing('roles', ['name' => 'Auditor Baru']);
    }

    public function test_role_validation_rejects_duplicates_and_unknown_permissions(): void
    {
        $response = $this->actingAsAdmin()->postJson('/api/v1/roles', [
            'name' => 'Admin',
            'permissions' => ['tidak-ada'],
        ]);

        $this->assertErrorEnvelope($response, 422);
        $response->assertJsonPath('errors.name.0', 'Nama role sudah digunakan.');

        $this->assertSame('Permission tidak valid.', $response->json('errors')['permissions.0'][0]);
    }

    public function test_role_in_use_cannot_be_deleted(): void
    {
        $operatorRole = Role::query()->where('name', 'Operator')->firstOrFail();

        $response = $this->actingAsAdmin()->deleteJson("/api/v1/roles/{$operatorRole->id}");

        $this->assertErrorEnvelope($response, 422);
        $response->assertJsonPath('errors.role.0', 'Role masih digunakan oleh pengguna dan tidak dapat dihapus.');
    }

    public function test_admin_role_is_protected(): void
    {
        $adminRole = Role::query()->where('name', 'Admin')->firstOrFail();

        $update = $this->actingAsAdmin()->putJson("/api/v1/roles/{$adminRole->id}", [
            'name' => 'Super Admin',
            'permissions' => [],
        ]);

        $this->assertErrorEnvelope($update, 422);
        $update->assertJsonPath('errors.role.0', 'Role Admin dilindungi dan tidak dapat diubah atau dihapus.');

        $delete = $this->actingAsAdmin()->deleteJson("/api/v1/roles/{$adminRole->id}");

        $this->assertErrorEnvelope($delete, 422);
        $delete->assertJsonPath('errors.role.0', 'Role Admin dilindungi dan tidak dapat diubah atau dihapus.');
    }

    public function test_permission_list_returns_all_permissions(): void
    {
        $response = $this->actingAsAdmin()->getJson('/api/v1/permissions');

        $response->assertOk();
        $this->assertCount(31, $response->json('data'));
        $response->assertJsonStructure([
            'data' => [['id', 'name', 'guard_name']],
        ]);
    }
}
