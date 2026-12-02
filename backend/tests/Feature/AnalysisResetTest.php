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

class AnalysisResetTest extends ApiTestCase
{
    private const ANALYSIS_TABLES = [
        'committee_decisions',
        'committee_reviews',
        'scholarship_quota_allocations',
        'scholarship_rankings',
        'scholarship_assessment_results',
        'scholarship_assessments',
        'fuzzy_simulation_results',
        'fuzzy_simulations',
        'scholarship_document_verifications',
        'scholarship_documents',
        'scholarship_application_values',
        'scholarship_applications',
        'beasiswa_scores',
        'mahasiswas',
    ];

    public function test_preview_and_reset_require_analysis_reset_permission(): void
    {
        $this->assertErrorEnvelope($this->actingAsOperator()->getJson('/api/v1/analysis/reset-preview'), 403);
        $this->assertErrorEnvelope(
            $this->actingAsOperator()->postJson('/api/v1/analysis/reset', ['confirmation' => 'RESET']),
            403,
        );
    }

    public function test_reset_requires_authentication(): void
    {
        $this->assertErrorEnvelope(
            $this->postJson('/api/v1/analysis/reset', ['confirmation' => 'RESET']),
            401,
        );
    }

    public function test_reset_requires_typed_confirmation(): void
    {
        $mahasiswa = Mahasiswa::factory()->create();

        $response = $this->actingAsAdmin()->postJson('/api/v1/analysis/reset', []);

        $this->assertErrorEnvelope($response, 422);
        $response->assertJsonValidationErrors(['confirmation']);
        $this->assertDatabaseHas('mahasiswas', ['id' => $mahasiswa->id]);
    }

    public function test_admin_reset_clears_analysis_data_and_keeps_configuration(): void
    {
        Storage::fake('local');

        $scheme = $this->makeConfiguredScheme();
        $this->prepareLockedVersion($scheme);

        $mahasiswa = $this->makeMahasiswa(['ipk' => 3.5, 'penghasilan_ortu' => 2_000_000]);

        $student = User::factory()->create(['mahasiswa_id' => $mahasiswa->id]);
        $student->assignRole('Mahasiswa');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $application = $this->makeApplication($scheme, $mahasiswa);

        $application->values()->create([
            'criteria_id' => $scheme->criteria()->firstOrFail()->id,
            'value_numeric' => 3.5,
        ]);

        $document = $application->documents()->create([
            'document_type' => 'ktm',
            'original_name' => 'ktm.pdf',
            'file_path' => "scholarship-documents/{$application->id}/ktm.pdf",
            'mime_type' => 'application/pdf',
            'size' => 1024,
            'status' => 'pending',
        ]);
        $document->verifications()->create(['status' => 'pending']);
        Storage::disk('local')->put($document->file_path, 'dummy');

        // Hasil simulasi dan asesmen resmi.
        $this->actingAsAdmin()
            ->postJson("/api/v1/schemes/{$scheme->id}/simulations", ['name' => 'Simulasi reset'])
            ->assertCreated();
        $assessment = $this->actingAsAdmin()
            ->postJson("/api/v1/schemes/{$scheme->id}/assessments")
            ->assertCreated()
            ->json('data');

        $this->assertDatabaseHas('scholarship_rankings', ['assessment_id' => $assessment['id']]);

        $preview = $this->actingAsAdmin()
            ->getJson('/api/v1/analysis/reset-preview')
            ->assertOk()
            ->json('data.counts');

        $this->assertSame(1, $preview['mahasiswas']);
        $this->assertSame(1, $preview['beasiswa_scores']);
        $this->assertSame(1, $preview['scholarship_applications']);
        $this->assertSame(1, $preview['scholarship_documents']);
        $this->assertSame(1, $preview['linked_student_accounts']);

        $this->actingAsAdmin()
            ->postJson('/api/v1/analysis/reset', ['confirmation' => 'RESET'])
            ->assertOk()
            ->assertJsonPath('data.student_accounts_deleted', 1);

        foreach (self::ANALYSIS_TABLES as $table) {
            $this->assertDatabaseCount($table, 0);
        }

        // Konfigurasi metode Tsukamoto tetap utuh.
        $this->assertDatabaseCount('scholarship_schemes', 1);
        $this->assertDatabaseCount('scholarship_scheme_versions', 1);
        $this->assertDatabaseCount('scholarship_criteria', 1);
        $this->assertDatabaseCount('fuzzy_variables', 2);
        $this->assertDatabaseCount('fuzzy_membership_functions', 2);
        $this->assertDatabaseCount('fuzzy_rules', 1);

        // Akun staf tetap ada, akun portal mahasiswa ikut dihapus.
        $this->assertDatabaseHas('users', ['id' => $this->admin()->id]);
        $this->assertDatabaseMissing('users', ['id' => $student->id]);

        Storage::disk('local')->assertMissing($document->file_path);
        $this->assertDatabaseHas('audit_logs', ['action' => 'analysis.reset']);
    }

    public function test_dashboard_and_analysis_views_are_empty_after_reset(): void
    {
        $this->makeMahasiswa();

        $this->actingAsAdmin()
            ->postJson('/api/v1/analysis/reset', ['confirmation' => 'RESET'])
            ->assertOk();

        $this->actingAsAdmin()
            ->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.stats.total_mahasiswa', 0)
            ->assertJsonPath('data.stats.sudah_dihitung', 0)
            ->assertJsonCount(0, 'data.top_scores')
            ->assertJsonCount(0, 'data.recent_mahasiswa');

        $this->actingAsAdmin()
            ->getJson('/api/v1/mahasiswas')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->actingAsAdmin()
            ->getJson('/api/v1/beasiswa-scores')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_staff_account_linked_to_mahasiswa_is_unlinked_not_deleted(): void
    {
        $mahasiswa = Mahasiswa::factory()->create();
        $staff = $this->userWithPermissions(['mahasiswa-list']);
        $staff->forceFill(['mahasiswa_id' => $mahasiswa->id])->save();

        $this->actingAsAdmin()
            ->postJson('/api/v1/analysis/reset', ['confirmation' => 'RESET'])
            ->assertOk()
            ->assertJsonPath('data.student_accounts_deleted', 0)
            ->assertJsonPath('data.student_accounts_unlinked', 1);

        $this->assertDatabaseHas('users', ['id' => $staff->id, 'mahasiswa_id' => null]);
    }

    private function makeConfiguredScheme(): ScholarshipScheme
    {
        $scheme = ScholarshipScheme::create([
            'code' => 'RESET-TEST',
            'name' => 'Beasiswa Uji Reset',
            'academic_year' => '2026/2027',
            'quota' => 1,
            'reserve_count' => 1,
            'requires_verification' => false,
            'status' => 'draft',
        ]);

        $criterion = $scheme->criteria()->create([
            'code' => 'ipk', 'name' => 'IPK', 'data_type' => 'decimal',
            'min_value' => 0, 'max_value' => 4, 'source' => 'mahasiswa',
            'is_required' => true, 'is_active' => true, 'is_fuzzy_input' => true,
        ]);

        $ipk = $scheme->variables()->create([
            'criteria_id' => $criterion->id, 'code' => 'ipk', 'name' => 'IPK', 'role' => 'input',
            'data_type' => 'decimal', 'domain_min' => 0, 'domain_max' => 4, 'is_active' => true,
        ]);
        $output = $scheme->variables()->create([
            'code' => 'prioritas', 'name' => 'Prioritas', 'role' => 'output',
            'data_type' => 'decimal', 'domain_min' => 0, 'domain_max' => 100, 'is_active' => true,
        ]);

        $ipkTinggi = $ipk->membershipFunctions()->create([
            'code' => 'tinggi', 'label' => 'Tinggi', 'type' => 'linear_up',
            'parameters' => ['a' => 2.8, 'b' => 3.6],
        ]);
        $outTinggi = $output->membershipFunctions()->create([
            'code' => 'tinggi', 'label' => 'Tinggi', 'type' => 'linear_up',
            'parameters' => ['a' => 40.0, 'b' => 90.0],
        ]);

        $scheme->rules()->create([
            'code' => 'R1', 'name' => 'IPK tinggi', 'operator' => 'AND',
            'output_membership_function_id' => $outTinggi->id, 'is_active' => true, 'priority' => 1,
        ])->conditions()->create([
            'fuzzy_variable_id' => $ipk->id,
            'fuzzy_membership_function_id' => $ipkTinggi->id,
            'sort_order' => 0,
        ]);

        return $scheme->fresh();
    }

    private function prepareLockedVersion(ScholarshipScheme $scheme): void
    {
        $version = $this->actingAsAdmin()
            ->postJson("/api/v1/schemes/{$scheme->id}/versions")
            ->assertCreated()
            ->json('data');

        $this->actingAsAdmin()
            ->postJson("/api/v1/schemes/{$scheme->id}/versions/{$version['id']}/approve")
            ->assertOk();
        $this->actingAsAdmin()
            ->postJson("/api/v1/schemes/{$scheme->id}/versions/{$version['id']}/lock")
            ->assertOk();
    }

    private function makeApplication(ScholarshipScheme $scheme, Mahasiswa $mahasiswa): ScholarshipApplication
    {
        return ScholarshipApplication::create([
            'scheme_id' => $scheme->id,
            'mahasiswa_id' => $mahasiswa->id,
            'application_number' => 'APP-RESET-'.uniqid(),
            'status' => ApplicationStatus::Approved->value,
            'submitted_at' => now(),
        ]);
    }
}
