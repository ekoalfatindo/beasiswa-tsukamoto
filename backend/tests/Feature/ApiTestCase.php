<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Models\User;
use App\Services\BeasiswaScoreService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

abstract class ApiTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    protected function admin(): User
    {
        return User::query()->where('email', 'admin@tsukamoto.test')->firstOrFail();
    }

    protected function operator(): User
    {
        return User::query()->where('email', 'operator@tsukamoto.test')->firstOrFail();
    }

    /**
     * @param  array<int, string>  $permissions
     */
    protected function userWithPermissions(array $permissions): User
    {
        $role = Role::create([
            'name' => 'Role-'.implode('-', $permissions),
            'guard_name' => 'web',
        ]);
        $role->syncPermissions($permissions);

        $user = User::factory()->create();
        $user->syncRoles([$role->name]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user->fresh();
    }

    protected function actingAsAdmin(): static
    {
        return $this->actingAs($this->admin(), 'sanctum');
    }

    protected function actingAsOperator(): static
    {
        return $this->actingAs($this->operator(), 'sanctum');
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function makeMahasiswa(array $overrides = []): Mahasiswa
    {
        $mahasiswa = Mahasiswa::factory()->create($overrides);
        app(BeasiswaScoreService::class)->recalculateFor($mahasiswa);

        return $mahasiswa->load('score');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function mahasiswaPayload(array $overrides = []): array
    {
        return array_merge([
            'nama' => 'Budi Santoso',
            'nama_pt' => 'Universitas Indonesia',
            'nim' => '1234567890',
            'alamat' => 'Jl. Merdeka No. 10, Jakarta',
            'telp' => '+62 812-3456-7890',
            'ipk' => 3.1,
            'penghasilan_ortu' => 3_250_000,
        ], $overrides);
    }

    protected function assertErrorEnvelope(TestResponse $response, int $status): void
    {
        $response->assertStatus($status)
            ->assertJsonPath('success', false);
    }
}
