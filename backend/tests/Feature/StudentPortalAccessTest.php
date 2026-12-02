<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Models\Mahasiswa;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipScheme;
use App\Models\User;
use Spatie\Permission\PermissionRegistrar;

/**
 * Pembatasan akses role Mahasiswa: hanya menu portal mahasiswa yang boleh
 * dibuka, sedangkan endpoint administrasi ditolak di backend (bukan hanya
 * disembunyikan di sidebar).
 */
class StudentPortalAccessTest extends ApiTestCase
{
    /**
     * @return array{0: User, 1: Mahasiswa}
     */
    private function student(array $overrides = []): array
    {
        $mahasiswa = Mahasiswa::factory()->create($overrides);
        $user = User::factory()->create(['mahasiswa_id' => $mahasiswa->id]);
        $user->assignRole('Mahasiswa');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return [$user->fresh(), $mahasiswa];
    }

    private function makeScheme(array $overrides = []): ScholarshipScheme
    {
        return ScholarshipScheme::create(array_merge([
            'code' => 'UJI',
            'name' => 'Beasiswa Uji Coba',
            'academic_year' => '2025/2026',
            'quota' => 5,
            'reserve_count' => 1,
            'requires_verification' => true,
            'status' => 'open_registration',
        ], $overrides));
    }

    private function makeApplication(ScholarshipScheme $scheme, Mahasiswa $mahasiswa): ScholarshipApplication
    {
        return ScholarshipApplication::create([
            'scheme_id' => $scheme->id,
            'mahasiswa_id' => $mahasiswa->id,
            'application_number' => 'APP-'.$mahasiswa->nim,
            'status' => ApplicationStatus::Approved->value,
            'submitted_at' => now(),
        ]);
    }

    public function test_mahasiswa_cannot_open_staff_endpoints(): void
    {
        [$user] = $this->student();

        foreach ([
            '/api/v1/mahasiswas',
            '/api/v1/beasiswa-scores',
            '/api/v1/applications',
            '/api/v1/users',
            '/api/v1/audit-logs',
            '/api/v1/analysis/reset-preview',
        ] as $endpoint) {
            $this->assertErrorEnvelope(
                $this->actingAs($user, 'sanctum')->getJson($endpoint),
                403,
            );
        }
    }

    public function test_mahasiswa_can_open_portal_endpoints(): void
    {
        [$user] = $this->student();
        $this->makeScheme();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/schemes')
            ->assertOk();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/my/scholarships')
            ->assertOk()
            ->assertJsonCount(1, 'data.schemes');

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/scholarship-results')
            ->assertOk()
            ->assertJsonPath('meta.total', 0);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.mahasiswa_id', $user->mahasiswa_id);
    }

    public function test_student_dashboard_returns_only_own_data(): void
    {
        [$user, $mahasiswa] = $this->student([
            'nama' => 'Ahmad Fauzi',
            'nim' => '2210421001',
            'ipk' => 3.85,
            'penghasilan_ortu' => 2_500_000,
        ]);

        $other = Mahasiswa::factory()->create(['nama' => 'Mahasiswa Lain', 'nim' => '2210421009']);
        $scheme = $this->makeScheme();

        $ownApplication = $this->makeApplication($scheme, $mahasiswa);
        $this->makeApplication($scheme, $other);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/dashboard');

        $response->assertOk()
            ->assertJsonPath('data.mode', 'student')
            ->assertJsonPath('data.mahasiswa.id', $mahasiswa->id)
            ->assertJsonPath('data.mahasiswa.nama', 'Ahmad Fauzi')
            ->assertJsonPath('data.open_scheme_count', 1)
            ->assertJsonMissingPath('data.stats')
            ->assertJsonCount(1, 'data.applications')
            ->assertJsonPath('data.applications.0.id', $ownApplication->id)
            ->assertJsonPath('data.applications.0.mahasiswa.id', $mahasiswa->id);

        // Ringkasan global (total mahasiswa lain) tidak boleh bocor.
        $this->assertArrayNotHasKey('stats', $response->json('data'));
    }

    public function test_staff_dashboard_still_returns_global_summary(): void
    {
        $this->makeMahasiswa(['nama' => 'Mahasiswa Reguler', 'nim' => '9910000002']);

        $this->actingAsAdmin()
            ->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.stats.total_mahasiswa', 1)
            ->assertJsonMissingPath('data.mode');
    }
}
