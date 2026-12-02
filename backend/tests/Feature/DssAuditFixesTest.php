<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Models\Mahasiswa;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipQuotaAllocation;
use App\Models\ScholarshipScheme;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\PermissionRegistrar;

/**
 * Regression test untuk bug yang ditemukan pada audit DSS.
 * Setiap test memverifikasi bahwa bug tidak lagi dapat direproduksi.
 */
class DssAuditFixesTest extends ApiTestCase
{
    /**
     * Skema minimal dengan satu kriteria input aplikasi (non-fuzzy) dan
     * konfigurasi fuzzy lengkap agar assessment bisa jalan.
     */
    private function makeScheme(array $schemeOverrides = [], array $criterionOverrides = []): ScholarshipScheme
    {
        $scheme = ScholarshipScheme::create(array_merge([
            'code' => 'AUDIT',
            'name' => 'Skema Audit',
            'academic_year' => '2025/2026',
            'quota' => 2,
            'reserve_count' => 1,
            'requires_verification' => true,
            'status' => 'open_registration',
        ], $schemeOverrides));

        $cApp = $scheme->criteria()->create(array_merge([
            'code' => 'jumlah_tanggungan', 'name' => 'Jumlah Tanggungan',
            'data_type' => 'integer', 'source' => 'application',
            'is_required' => true, 'is_active' => true,
        ], $criterionOverrides));

        $cIpk = $scheme->criteria()->create([
            'code' => 'ipk', 'name' => 'IPK', 'data_type' => 'decimal',
            'min_value' => 0, 'max_value' => 4, 'source' => 'mahasiswa',
            'is_required' => true, 'is_active' => true, 'is_fuzzy_input' => true,
        ]);

        $varApp = $scheme->variables()->create([
            'criteria_id' => $cApp->id, 'code' => 'tanggungan', 'name' => 'Tanggungan',
            'role' => 'input', 'data_type' => 'integer', 'domain_min' => 0, 'domain_max' => 10,
            'is_active' => true,
        ]);
        $varIpk = $scheme->variables()->create([
            'criteria_id' => $cIpk->id, 'code' => 'ipk', 'name' => 'IPK',
            'role' => 'input', 'data_type' => 'decimal', 'domain_min' => 0, 'domain_max' => 4,
            'is_active' => true,
        ]);
        $out = $scheme->variables()->create([
            'code' => 'prioritas', 'name' => 'Prioritas', 'role' => 'output',
            'data_type' => 'decimal', 'domain_min' => 0, 'domain_max' => 100, 'is_active' => true,
        ]);

        $tMfs = $varApp->membershipFunctions()->createMany([
            ['code' => 'sedikit', 'label' => 'Sedikit', 'type' => 'linear_up', 'parameters' => ['a' => 0, 'b' => 4]],
            ['code' => 'banyak', 'label' => 'Banyak', 'type' => 'linear_up', 'parameters' => ['a' => 3, 'b' => 8]],
        ]);
        $iMfs = $varIpk->membershipFunctions()->createMany([
            ['code' => 'rendah', 'label' => 'Rendah', 'type' => 'linear_down', 'parameters' => ['a' => 2.0, 'b' => 3.0]],
            ['code' => 'tinggi', 'label' => 'Tinggi', 'type' => 'linear_up', 'parameters' => ['a' => 2.5, 'b' => 3.5]],
        ]);
        $oMfs = $out->membershipFunctions()->createMany([
            ['code' => 'rendah', 'label' => 'Rendah', 'type' => 'linear_down', 'parameters' => ['a' => 20.0, 'b' => 60.0]],
            ['code' => 'tinggi', 'label' => 'Tinggi', 'type' => 'linear_up', 'parameters' => ['a' => 40.0, 'b' => 90.0]],
        ]);

        // Ambil id MF yang baru dibuat (createMany mengembalikan collection model).
        $tSedikit = $tMfs->firstWhere('code', 'sedikit');
        $iTinggi = $iMfs->firstWhere('code', 'tinggi');
        $oTinggi = $oMfs->firstWhere('code', 'tinggi');

        $scheme->rules()->create([
            'code' => 'R1', 'name' => 'Tanggungan banyak & IPK tinggi', 'operator' => 'AND',
            'output_membership_function_id' => $oTinggi->id, 'is_active' => true, 'priority' => 1,
        ])->conditions()->createMany([
            ['fuzzy_variable_id' => $varApp->id, 'fuzzy_membership_function_id' => $tSedikit->id, 'sort_order' => 0],
            ['fuzzy_variable_id' => $varIpk->id, 'fuzzy_membership_function_id' => $iTinggi->id, 'sort_order' => 1],
        ]);

        return $scheme->fresh();
    }

    private function studentUser(): User
    {
        $mahasiswa = Mahasiswa::factory()->create(['ipk' => 3.4]);
        $user = User::factory()->create(['mahasiswa_id' => $mahasiswa->id]);
        $user->assignRole('Mahasiswa');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }

    private function lockedVersion(ScholarshipScheme $scheme): array
    {
        $version = $this->actingAsAdmin()
            ->postJson("/api/v1/schemes/{$scheme->id}/versions")->assertCreated()->json('data');
        $this->actingAsAdmin()->postJson("/api/v1/schemes/{$scheme->id}/versions/{$version['id']}/approve");
        $this->actingAsAdmin()->postJson("/api/v1/schemes/{$scheme->id}/versions/{$version['id']}/lock");

        return $version;
    }

    private function approvedApplication(ScholarshipScheme $scheme): ScholarshipApplication
    {
        $mahasiswa = Mahasiswa::factory()->create(['ipk' => 3.4]);

        return ScholarshipApplication::create([
            'scheme_id' => $scheme->id,
            'mahasiswa_id' => $mahasiswa->id,
            'application_number' => 'APP-AUDIT-'.uniqid(),
            'status' => ApplicationStatus::Approved->value,
            'submitted_at' => now(),
        ]);
    }

    // ---------- BUG: version_id draft bypass ----------

    public function test_assessment_rejects_draft_version_id(): void
    {
        $scheme = $this->makeScheme(['status' => 'draft']);

        // Versi draft (belum approve/lock).
        $version = $this->actingAsAdmin()
            ->postJson("/api/v1/schemes/{$scheme->id}/versions")->assertCreated()->json('data');

        $this->actingAsAdmin()
            ->postJson("/api/v1/schemes/{$scheme->id}/assessments", [
                'version_id' => $version['id'],
            ])
            ->assertUnprocessable();
    }

    // ---------- BUG: saveValues menerima criteria_id skema lain ----------

    public function test_save_values_rejects_foreign_criteria(): void
    {
        Storage::fake('local');
        $scheme = $this->makeScheme();
        $other = $this->makeScheme(['code' => 'LAIN', 'name' => 'Skema Lain']);
        $foreignCriterion = $other->criteria()->first();

        $user = $this->studentUser();
        $application = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/my/scholarships/{$scheme->id}/apply")
            ->assertCreated()->json('data');

        $this->actingAs($user, 'sanctum')
            ->putJson("/api/v1/my/applications/{$application['id']}/values", [
                'values' => [['criteria_id' => $foreignCriterion->id, 'value_numeric' => 5]],
            ])
            ->assertUnprocessable();
    }

    // ---------- BUG: baris nilai kosong lolos validasi wajib ----------

    public function test_submit_rejects_empty_required_value_row(): void
    {
        Storage::fake('local');
        $scheme = $this->makeScheme();
        $user = $this->studentUser();

        $application = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/my/scholarships/{$scheme->id}/apply")
            ->assertCreated()->json('data');

        $criterion = $scheme->criteria()->where('code', 'jumlah_tanggungan')->firstOrFail();

        // Simpan baris nilai dengan SEMUA kolom null — tidak boleh dianggap terisi.
        $this->actingAs($user, 'sanctum')
            ->putJson("/api/v1/my/applications/{$application['id']}/values", [
                'values' => [['criteria_id' => $criterion->id]],
            ])
            ->assertOk();

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/my/applications/{$application['id']}/submit")
            ->assertUnprocessable();
    }

    // ---------- BUG: registration_start tidak ditegakkan ----------

    public function test_registration_start_blocks_early_application(): void
    {
        Storage::fake('local');
        $scheme = $this->makeScheme([
            'status' => 'open_registration',
            'registration_start' => now()->addDays(5)->toDateString(),
        ]);
        $user = $this->studentUser();

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/my/scholarships/{$scheme->id}/apply")
            ->assertUnprocessable();
    }

    // ---------- SEC: document_type path traversal ----------

    public function test_document_type_rejects_path_traversal(): void
    {
        Storage::fake('local');
        $scheme = $this->makeScheme();
        $user = $this->studentUser();

        $application = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/my/scholarships/{$scheme->id}/apply")
            ->assertCreated()->json('data');

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/my/applications/{$application['id']}/documents", [
                'document_type' => '../../etc/passwd',
                'file' => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf'),
            ])
            ->assertUnprocessable();
    }

    // ---------- BUG: finalize tanpa keputusan komite utk semua kandidat ----------

    public function test_finalize_blocked_until_all_ranked_decided(): void
    {
        Storage::fake('local');
        $scheme = $this->makeScheme(['status' => 'approved']);
        $this->lockedVersion($scheme);

        // Dua kandidat approved agar keduanya masuk ranking.
        $appA = $this->approvedApplication($scheme);
        $appB = $this->approvedApplication($scheme);
        // Isi nilai input aplikasi (kriteria tanggungan) agar resolve jalan.
        $crit = $scheme->criteria()->where('code', 'jumlah_tanggungan')->firstOrFail();
        $appA->values()->create(['criteria_id' => $crit->id, 'value_numeric' => 5]);
        $appB->values()->create(['criteria_id' => $crit->id, 'value_numeric' => 2]);

        $assessment = $this->actingAsAdmin()
            ->postJson("/api/v1/schemes/{$scheme->id}/assessments")->assertCreated()->json('data');

        // Putuskan hanya satu kandidat → finalize harus ditolak.
        $committee = $this->userWithPermissions([
            'scheme-list', 'application-list', 'assessment-list',
            'committee-review', 'committee-decide',
        ]);
        $this->actingAs($committee)
            ->postJson("/api/v1/assessments/{$assessment['id']}/decisions", [
                'application_id' => $appA->id,
                'final_status' => 'recommended',
                'reason' => 'Sesuai rekomendasi sistem.',
            ])
            ->assertCreated();

        $this->actingAsAdmin()
            ->postJson("/api/v1/assessments/{$assessment['id']}/finalize")
            ->assertUnprocessable();

        // Putuskan kandidat kedua → finalize berhasil.
        $this->actingAs($committee)
            ->postJson("/api/v1/assessments/{$assessment['id']}/decisions", [
                'application_id' => $appB->id,
                'final_status' => 'reserve',
                'reason' => 'Cadangan.',
            ])
            ->assertCreated();

        $this->actingAsAdmin()
            ->postJson("/api/v1/assessments/{$assessment['id']}/finalize")
            ->assertOk()
            ->assertJsonPath('data.status', 'finalized');
    }

    // ---------- BUG: keputusan komite tidak sinkron ke quota_allocations ----------

    public function test_committee_decision_syncs_quota_allocation(): void
    {
        Storage::fake('local');
        $scheme = $this->makeScheme(['status' => 'approved']);
        $this->lockedVersion($scheme);

        $app = $this->approvedApplication($scheme);
        $crit = $scheme->criteria()->where('code', 'jumlah_tanggungan')->firstOrFail();
        $app->values()->create(['criteria_id' => $crit->id, 'value_numeric' => 6]);

        $assessment = $this->actingAsAdmin()
            ->postJson("/api/v1/schemes/{$scheme->id}/assessments")->assertCreated()->json('data');

        // Pastikan ada alokasi awal.
        $allocation = ScholarshipQuotaAllocation::where('assessment_id', $assessment['id'])
            ->where('application_id', $app->id)->first();
        $this->assertNotNull($allocation);
        $this->assertSame('recommended', $allocation->status);

        // Komite demote ke not_recommended → alokasi harus ikut berubah.
        $committee = $this->userWithPermissions([
            'scheme-list', 'application-list', 'assessment-list',
            'committee-review', 'committee-decide',
        ]);
        $this->actingAs($committee)
            ->postJson("/api/v1/assessments/{$assessment['id']}/decisions", [
                'application_id' => $app->id,
                'final_status' => 'not_recommended',
                'reason' => 'Tidak memenuhi kriteria komite.',
            ])
            ->assertCreated();

        $this->assertSame('not_recommended', $allocation->fresh()->status);
        $this->assertNull($allocation->fresh()->allocated_at);
    }
}
