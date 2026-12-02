<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\AssessmentStatus;
use App\Enums\SelectionStatus;
use App\Models\Mahasiswa;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipAssessment;
use App\Models\ScholarshipAssessmentResult;
use App\Models\ScholarshipRanking;
use App\Models\ScholarshipScheme;
use App\Models\User;
use Spatie\Permission\PermissionRegistrar;

/**
 * Endpoint "Beasiswa Saya" (/scholarship-results): mahasiswa hanya boleh
 * membaca data miliknya sendiri (anti-IDOR), staf dapat melihat seluruh data
 * dan memfilter berdasarkan mahasiswa, skema, pencarian, serta status seleksi.
 */
class ScholarshipResultTest extends ApiTestCase
{
    private function makeScheme(string $code = 'UJI'): ScholarshipScheme
    {
        return ScholarshipScheme::create([
            'code' => $code,
            'name' => 'Beasiswa Uji Coba',
            'academic_year' => '2025/2026',
            'quota' => 5,
            'reserve_count' => 1,
            'requires_verification' => true,
            'status' => 'assessment',
        ]);
    }

    private function makeApplication(
        ScholarshipScheme $scheme,
        Mahasiswa $mahasiswa,
        string $status = 'approved',
    ): ScholarshipApplication {
        return ScholarshipApplication::create([
            'scheme_id' => $scheme->id,
            'mahasiswa_id' => $mahasiswa->id,
            'application_number' => 'APP-'.$scheme->code.'-'.$mahasiswa->nim,
            'status' => $status,
            'submitted_at' => now(),
        ]);
    }

    /**
     * Membuat peringkat + hasil assessment resmi untuk sebuah aplikasi.
     */
    private function attachRanking(
        ScholarshipApplication $application,
        int $rank,
        SelectionStatus $selection,
    ): void {
        $scheme = $application->scheme;

        $version = $scheme->versions()->firstOrCreate(
            ['version' => '1.0'],
            [
                'status' => 'locked',
                'configuration' => [],
                'checksum' => str_repeat('a', 64),
                'locked_at' => now(),
            ],
        );

        $assessment = ScholarshipAssessment::firstOrCreate(
            ['scheme_id' => $scheme->id, 'version' => 1],
            [
                'scheme_version_id' => $version->id,
                'status' => AssessmentStatus::Completed->value,
                'configuration_snapshot' => [],
                'quota' => 5,
                'candidate_count' => 1,
            ],
        );

        $score = 100 - $rank;

        ScholarshipRanking::create([
            'assessment_id' => $assessment->id,
            'application_id' => $application->id,
            'rank' => $rank,
            'score' => $score,
            'status' => $selection->value,
            'is_tie' => false,
        ]);

        ScholarshipAssessmentResult::create([
            'assessment_id' => $assessment->id,
            'application_id' => $application->id,
            'mahasiswa_id' => $application->mahasiswa_id,
            'score' => $score,
            'rank' => $rank,
            'status' => $selection->value,
            'detail' => [],
        ]);
    }

    private function studentUser(Mahasiswa $mahasiswa): User
    {
        $user = User::factory()->create(['mahasiswa_id' => $mahasiswa->id]);
        $user->assignRole('Mahasiswa');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user->fresh();
    }

    public function test_guest_cannot_read_scholarship_results(): void
    {
        $this->assertErrorEnvelope($this->getJson('/api/v1/scholarship-results'), 401);
    }

    public function test_student_only_receives_own_results_and_cannot_override_student_filter(): void
    {
        $scheme = $this->makeScheme();
        $own = Mahasiswa::factory()->create(['nama' => 'Pemilik Data', 'nim' => '9000000001']);
        $other = Mahasiswa::factory()->create(['nama' => 'Mahasiswa Lain', 'nim' => '9000000002']);

        $ownApplication = $this->makeApplication($scheme, $own);
        $otherApplication = $this->makeApplication($scheme, $other);

        $this->attachRanking($ownApplication, 1, SelectionStatus::Recommended);
        $this->attachRanking($otherApplication, 2, SelectionStatus::NotRecommended);

        $student = $this->studentUser($own);

        // Parameter mahasiswa_id milik orang lain harus diabaikan.
        $response = $this->actingAs($student, 'sanctum')
            ->getJson("/api/v1/scholarship-results?mahasiswa_id={$other->id}");

        $response->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.mahasiswa.id', $own->id)
            ->assertJsonPath('data.0.mahasiswa.nim', '9000000001')
            ->assertJsonPath('data.0.rank', 1)
            ->assertJsonPath('data.0.score', 99)
            ->assertJsonPath('data.0.selection_status', 'recommended')
            ->assertJsonPath('data.0.selection_label', 'Lolos');
    }

    public function test_student_without_applications_gets_empty_result(): void
    {
        $scheme = $this->makeScheme();
        $other = Mahasiswa::factory()->create(['nim' => '9000000010']);
        $this->makeApplication($scheme, $other);

        $student = $this->studentUser(Mahasiswa::factory()->create(['nim' => '9000000011']));

        $this->actingAs($student, 'sanctum')
            ->getJson('/api/v1/scholarship-results')
            ->assertOk()
            ->assertJsonPath('meta.total', 0)
            ->assertJsonPath('data', []);
    }

    public function test_staff_can_filter_by_student_search_scheme_and_selection(): void
    {
        $scheme = $this->makeScheme();
        $putri = Mahasiswa::factory()->create(['nama' => 'Putri Utami', 'nim' => '2210451001']);
        $budi = Mahasiswa::factory()->create(['nama' => 'Budi Santoso', 'nim' => '2210421002']);

        $putriApplication = $this->makeApplication($scheme, $putri);
        $budiApplication = $this->makeApplication($scheme, $budi);

        $this->attachRanking($putriApplication, 1, SelectionStatus::Recommended);
        $this->attachRanking($budiApplication, 2, SelectionStatus::Reserve);

        // Seluruh data terlihat oleh staf.
        $this->actingAsAdmin()
            ->getJson('/api/v1/scholarship-results')
            ->assertOk()
            ->assertJsonPath('meta.total', 2);

        // Filter mahasiswa.
        $this->actingAsAdmin()
            ->getJson("/api/v1/scholarship-results?mahasiswa_id={$putri->id}")
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.mahasiswa.nim', '2210451001');

        // Pencarian nama/NIM.
        $this->actingAsAdmin()
            ->getJson('/api/v1/scholarship-results?q=Budi')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.mahasiswa.nama', 'Budi Santoso');

        $this->actingAsAdmin()
            ->getJson('/api/v1/scholarship-results?q=2210421002')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.mahasiswa.nim', '2210421002');

        // Filter skema.
        $this->actingAsAdmin()
            ->getJson("/api/v1/scholarship-results?scheme_id={$scheme->id}")
            ->assertOk()
            ->assertJsonPath('meta.total', 2);

        // Filter status seleksi.
        $this->actingAsAdmin()
            ->getJson('/api/v1/scholarship-results?selection=reserve')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.mahasiswa.nim', '2210421002')
            ->assertJsonPath('data.0.selection_label', 'Cadangan');

        // Filter status pendaftaran.
        $this->actingAsAdmin()
            ->getJson('/api/v1/scholarship-results?status=submitted')
            ->assertOk()
            ->assertJsonPath('meta.total', 0);
    }

    public function test_staff_without_application_permission_is_forbidden(): void
    {
        $scheme = $this->makeScheme();
        $mahasiswa = Mahasiswa::factory()->create(['nim' => '9000000020']);
        $this->makeApplication($scheme, $mahasiswa);

        $actor = $this->userWithPermissions(['scheme-list']);

        $this->assertErrorEnvelope(
            $this->actingAs($actor, 'sanctum')->getJson('/api/v1/scholarship-results'),
            403,
        );
    }

    public function test_operator_can_read_all_results(): void
    {
        $scheme = $this->makeScheme();
        $first = Mahasiswa::factory()->create(['nim' => '9000000030']);
        $second = Mahasiswa::factory()->create(['nim' => '9000000031']);

        $this->makeApplication($scheme, $first);
        $this->makeApplication($scheme, $second, ApplicationStatus::Submitted->value);

        $this->actingAsOperator()
            ->getJson('/api/v1/scholarship-results')
            ->assertOk()
            ->assertJsonPath('meta.total', 2);
    }
}
