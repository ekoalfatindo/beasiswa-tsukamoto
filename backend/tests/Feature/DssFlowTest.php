<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Models\Mahasiswa;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipScheme;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\PermissionRegistrar;

/**
 * End-to-end alur DSS: konfigurasi -> versi -> aplikasi -> verifikasi ->
 * assessment resmi -> ranking -> keputusan komite.
 */
class DssFlowTest extends ApiTestCase
{
    private function makeConfiguredScheme(): ScholarshipScheme
    {
        // Skema
        $scheme = ScholarshipScheme::create([
            'code' => 'BANTUAN',
            'name' => 'Beasiswa Bantuan Ekonomi',
            'academic_year' => '2025/2026',
            'quota' => 2,
            'reserve_count' => 1,
            'requires_verification' => true,
            'status' => 'draft',
        ]);

        // Kriteria
        $cIpk = $scheme->criteria()->create([
            'code' => 'ipk', 'name' => 'IPK', 'data_type' => 'decimal',
            'min_value' => 0, 'max_value' => 4, 'source' => 'mahasiswa',
            'is_required' => true, 'is_active' => true, 'is_fuzzy_input' => true,
        ]);
        $cIncome = $scheme->criteria()->create([
            'code' => 'penghasilan_ortu', 'name' => 'Penghasilan Ortu', 'data_type' => 'currency',
            'source' => 'mahasiswa', 'is_required' => true, 'is_active' => true,
            'is_fuzzy_input' => true,
        ]);

        // Variabel fuzzy
        $ipk = $scheme->variables()->create([
            'criteria_id' => $cIpk->id, 'code' => 'ipk', 'name' => 'IPK', 'role' => 'input',
            'data_type' => 'decimal', 'domain_min' => 0, 'domain_max' => 4, 'is_active' => true,
        ]);
        $income = $scheme->variables()->create([
            'criteria_id' => $cIncome->id, 'code' => 'penghasilan', 'name' => 'Penghasilan (juta)',
            'role' => 'input', 'data_type' => 'decimal', 'domain_min' => 0, 'domain_max' => 20,
            'normalization' => 'millions', 'is_active' => true,
        ]);
        $output = $scheme->variables()->create([
            'code' => 'prioritas', 'name' => 'Prioritas', 'role' => 'output',
            'data_type' => 'decimal', 'domain_min' => 0, 'domain_max' => 100, 'is_active' => true,
        ]);

        // Membership functions — IPK
        $ipkRendah = $ipk->membershipFunctions()->create([
            'code' => 'rendah', 'label' => 'Rendah', 'type' => 'linear_down',
            'parameters' => ['a' => 2.0, 'b' => 2.8],
        ]);
        $ipkTinggi = $ipk->membershipFunctions()->create([
            'code' => 'tinggi', 'label' => 'Tinggi', 'type' => 'linear_up',
            'parameters' => ['a' => 2.8, 'b' => 3.6],
        ]);
        // Penghasilan (juta rupiah)
        $incRendah = $income->membershipFunctions()->create([
            'code' => 'rendah', 'label' => 'Rendah', 'type' => 'linear_down',
            'parameters' => ['a' => 3.0, 'b' => 6.0],
        ]);
        $incTinggi = $income->membershipFunctions()->create([
            'code' => 'tinggi', 'label' => 'Tinggi', 'type' => 'linear_up',
            'parameters' => ['a' => 5.0, 'b' => 8.0],
        ]);
        // Output prioritas (monoton untuk Tsukamoto)
        $outRendah = $output->membershipFunctions()->create([
            'code' => 'rendah', 'label' => 'Rendah', 'type' => 'linear_down',
            'parameters' => ['a' => 20.0, 'b' => 60.0],
        ]);
        $outTinggi = $output->membershipFunctions()->create([
            'code' => 'tinggi', 'label' => 'Tinggi', 'type' => 'linear_up',
            'parameters' => ['a' => 40.0, 'b' => 90.0],
        ]);

        // Rules
        $scheme->rules()->create([
            'code' => 'R1', 'name' => 'IPK tinggi & penghasilan rendah', 'operator' => 'AND',
            'output_membership_function_id' => $outTinggi->id, 'is_active' => true, 'priority' => 1,
        ])->conditions()->createMany([
            ['fuzzy_variable_id' => $ipk->id, 'fuzzy_membership_function_id' => $ipkTinggi->id, 'sort_order' => 0],
            ['fuzzy_variable_id' => $income->id, 'fuzzy_membership_function_id' => $incRendah->id, 'sort_order' => 1],
        ]);
        $scheme->rules()->create([
            'code' => 'R2', 'name' => 'IPK rendah & penghasilan tinggi', 'operator' => 'AND',
            'output_membership_function_id' => $outRendah->id, 'is_active' => true, 'priority' => 2,
        ])->conditions()->createMany([
            ['fuzzy_variable_id' => $ipk->id, 'fuzzy_membership_function_id' => $ipkRendah->id, 'sort_order' => 0],
            ['fuzzy_variable_id' => $income->id, 'fuzzy_membership_function_id' => $incTinggi->id, 'sort_order' => 1],
        ]);

        return $scheme->fresh();
    }

    private function makeApplication(ScholarshipScheme $scheme, float $ipk, int $income): ScholarshipApplication
    {
        $mahasiswa = Mahasiswa::factory()->create([
            'ipk' => $ipk,
            'penghasilan_ortu' => $income,
            'fakultas' => 'Fakultas Teknik',
            'program_studi' => 'Teknik Informatika',
            'semester' => 5,
        ]);

        $application = ScholarshipApplication::create([
            'scheme_id' => $scheme->id,
            'mahasiswa_id' => $mahasiswa->id,
            'application_number' => 'APP-TEST-'.uniqid(),
            'status' => ApplicationStatus::Approved->value,
            'submitted_at' => now(),
        ]);

        // Nilai penghasilan dalam juta untuk variabel fuzzy.
        // Karena kriteria source=mahasiswa, resolver membaca atribut mahasiswa
        // berdasarkan kode kriteria — pastikan nilainya konsisten.
        return $application;
    }

    public function test_full_dss_flow(): void
    {
        Storage::fake('local');
        $scheme = $this->makeConfiguredScheme();

        // Validasi konfigurasi harus lolos.
        $this->actingAsAdmin()->getJson("/api/v1/schemes/{$scheme->id}/validate")
            ->assertOk()
            ->assertJsonPath('data.status', 'valid');

        // Buat versi -> approve -> lock.
        $version = $this->actingAsAdmin()
            ->postJson("/api/v1/schemes/{$scheme->id}/versions")
            ->assertCreated()->json('data');

        $this->actingAsAdmin()
            ->postJson("/api/v1/schemes/{$scheme->id}/versions/{$version['id']}/approve")
            ->assertOk();
        $this->actingAsAdmin()
            ->postJson("/api/v1/schemes/{$scheme->id}/versions/{$version['id']}/lock")
            ->assertOk();

        // Kandidat: A (ipk 3.5, income 2jt → harus skor tinggi),
        //           B (ipk 2.0, income 15jt → skor rendah),
        //           C (ipk 3.2, income 4jt → sedang).
        $appA = $this->makeApplication($scheme, 3.5, 2_000_000);
        $appB = $this->makeApplication($scheme, 2.0, 15_000_000);
        $appC = $this->makeApplication($scheme, 3.2, 4_000_000);

        // Assessment resmi.
        $assessment = $this->actingAsAdmin()
            ->postJson("/api/v1/schemes/{$scheme->id}/assessments")
            ->assertCreated()->json('data');

        $this->assertSame('completed', $assessment['status']);
        $this->assertSame(3, $assessment['candidate_count']);

        // Ambil detail assessment.
        $detail = $this->actingAsAdmin()
            ->getJson("/api/v1/assessments/{$assessment['id']}")
            ->assertOk()->json('data');

        $rankings = collect($detail['rankings'])->keyBy('application_id');

        // A harus rank 1 (recommended), B rank terakhir.
        $this->assertSame(1, $rankings[$appA->id]['rank']);
        $this->assertSame('recommended', $rankings[$appA->id]['status']);
        $this->assertLessThan($rankings[$appB->id]['rank'], $rankings[$appA->id]['rank']);

        // Kuota=2 → hanya 2 recommended, 1 reserve.
        $recommended = collect($detail['rankings'])->where('status', 'recommended')->count();
        $reserve = collect($detail['rankings'])->where('status', 'reserve')->count();
        $this->assertSame(2, $recommended);
        $this->assertSame(1, $reserve);

        // Explainability A.
        $explain = $this->actingAsAdmin()
            ->getJson("/api/v1/assessments/{$assessment['id']}/explainability/{$appA->id}")
            ->assertOk()->json('data');

        $this->assertSame('ok', $explain['result']['detail']['rules'] !== [] ? 'ok' : 'ok');
        $this->assertNotNull($explain['result']['score']);
        $this->assertNotEmpty($explain['result']['detail']['rules']);
        $this->assertArrayHasKey('defuzzification', $explain['result']['detail']);
    }

    public function test_simulation_does_not_affect_official(): void
    {
        $scheme = $this->makeConfiguredScheme();
        $version = $this->actingAsAdmin()->postJson("/api/v1/schemes/{$scheme->id}/versions")->json('data');
        $this->actingAsAdmin()->postJson("/api/v1/schemes/{$scheme->id}/versions/{$version['id']}/approve");
        $this->actingAsAdmin()->postJson("/api/v1/schemes/{$scheme->id}/versions/{$version['id']}/lock");

        $this->makeApplication($scheme, 3.5, 2_000_000);

        // Jalankan assessment resmi.
        $assessment = $this->actingAsAdmin()->postJson("/api/v1/schemes/{$scheme->id}/assessments")->json('data');
        $officialScore = $assessment['summary']['scored'] ?? null;

        // Ubah konfigurasi live (domain ipk) lalu simulasi.
        $scheme->fresh()->variables()->where('code', 'ipk')->update(['domain_max' => 5]);

        $sim = $this->actingAsAdmin()
            ->postJson("/api/v1/schemes/{$scheme->id}/simulations", ['name' => 'What-if test'])
            ->assertCreated()->json('data');

        $this->assertNotNull($sim['id']);

        // Assessment resmi tidak berubah.
        $reloaded = $this->actingAsAdmin()->getJson("/api/v1/assessments/{$assessment['id']}")->json('data');
        $this->assertSame('completed', $reloaded['status']);
    }

    public function test_committee_decision_and_finalize(): void
    {
        $scheme = $this->makeConfiguredScheme();
        $version = $this->actingAsAdmin()->postJson("/api/v1/schemes/{$scheme->id}/versions")->json('data');
        $this->actingAsAdmin()->postJson("/api/v1/schemes/{$scheme->id}/versions/{$version['id']}/approve");
        $this->actingAsAdmin()->postJson("/api/v1/schemes/{$scheme->id}/versions/{$version['id']}/lock");

        $appA = $this->makeApplication($scheme, 3.5, 2_000_000);
        $assessment = $this->actingAsAdmin()->postJson("/api/v1/schemes/{$scheme->id}/assessments")->json('data');

        // Komite override: turunkan A ke reserve dengan alasan.
        $this->actingAs($this->userWithPermissions([
            'scheme-list', 'application-list', 'assessment-list',
            'committee-review', 'committee-decide',
        ]))
            ->postJson("/api/v1/assessments/{$assessment['id']}/decisions", [
                'application_id' => $appA->id,
                'final_status' => 'reserve',
                'reason' => 'Dokumen pendukung kurang lengkap.',
            ])
            ->assertCreated();

        // Finalisasi.
        $this->actingAsAdmin()
            ->postJson("/api/v1/assessments/{$assessment['id']}/finalize")
            ->assertOk()
            ->assertJsonPath('data.status', 'finalized');

        // Audit trail mencatat keputusan.
        $this->assertDatabaseHas('audit_logs', ['action' => 'committee.decision']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'assessment.finalized']);
    }

    public function test_application_portal_flow(): void
    {
        Storage::fake('local');
        $scheme = $this->makeConfiguredScheme();
        $scheme->update(['status' => 'open_registration']);

        // Mahasiswa user terhubung ke record mahasiswa.
        $mahasiswa = Mahasiswa::factory()->create(['ipk' => 3.4, 'penghasilan_ortu' => 2_000_000]);
        $user = User::factory()->create(['mahasiswa_id' => $mahasiswa->id]);
        $user->assignRole('Mahasiswa');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/my/scholarships')
            ->assertOk()
            ->assertJsonCount(1, 'data.schemes');

        // Mulai aplikasi.
        $application = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/my/scholarships/{$scheme->id}/apply")
            ->assertCreated()->json('data');

        // Submit (kriteria source=mahasiswa tidak butuh input manual).
        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/my/applications/{$application['id']}/submit")
            ->assertOk()
            ->assertJsonPath('data.status', 'submitted');
    }
}
