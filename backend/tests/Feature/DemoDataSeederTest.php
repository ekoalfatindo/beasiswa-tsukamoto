<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AssessmentStatus;
use App\Enums\SelectionStatus;
use App\Models\Mahasiswa;
use App\Models\ScholarshipAssessment;
use App\Models\ScholarshipScheme;
use App\Models\User;
use Database\Seeders\DemoAssessmentSeeder;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\PermissionRegistrar;

/**
 * Data demo harus benar-benar berasal dari perhitungan Fuzzy Tsukamoto:
 * 8 kandidat terverifikasi, 5 penerima utama, 1 cadangan, dan sisanya tidak
 * lolos — bukan status yang diisi manual.
 */
class DemoDataSeederTest extends ApiTestCase
{
    public function test_demo_seed_produces_exactly_five_computed_recipients(): void
    {
        Storage::fake('local');

        $this->seed();

        // Minimal 10 mahasiswa demo dengan profil bervariasi.
        $this->assertGreaterThanOrEqual(10, Mahasiswa::query()->count());

        $scheme = ScholarshipScheme::query()->where('code', 'PRESTASI')->firstOrFail();

        $assessment = ScholarshipAssessment::query()
            ->where('scheme_id', $scheme->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame(AssessmentStatus::Completed, $assessment->status);
        $this->assertSame(8, $assessment->rankings()->count());

        $this->assertSame(
            5,
            $assessment->rankings()->where('status', SelectionStatus::Recommended->value)->count(),
        );
        $this->assertSame(
            1,
            $assessment->rankings()->where('status', SelectionStatus::Reserve->value)->count(),
        );
        $this->assertSame(
            2,
            $assessment->rankings()->where('status', SelectionStatus::NotRecommended->value)->count(),
        );

        // Skor berasal dari perhitungan dan urut menurun mengikuti peringkat.
        $rankings = $assessment->rankings()->orderBy('rank')->get();

        $this->assertNotNull($rankings->first()->score);

        $previousScore = null;
        foreach ($rankings as $ranking) {
            $this->assertNotNull($ranking->score);
            $this->assertDatabaseHas('scholarship_assessment_results', [
                'assessment_id' => $assessment->id,
                'application_id' => $ranking->application_id,
            ]);

            if ($previousScore !== null) {
                $this->assertLessThanOrEqual($previousScore, $ranking->score);
            }

            $previousScore = $ranking->score;
        }
    }

    public function test_demo_recipients_are_visible_to_student_and_staff(): void
    {
        Storage::fake('local');

        $this->seed();

        $student = User::query()->where('email', 'mahasiswa@tsukamoto.test')->firstOrFail();

        $this->assertNotNull($student->mahasiswa_id);
        $this->assertTrue($student->hasRole('Mahasiswa'));

        // Role Mahasiswa tidak lagi memiliki izin administrasi.
        $this->assertFalse($student->hasPermissionTo('mahasiswa-list'));
        $this->assertFalse($student->hasPermissionTo('beasiswa-list'));
        $this->assertTrue($student->hasPermissionTo('scheme-list'));

        // Mahasiswa hanya melihat hasil miliknya sendiri.
        $own = $this->actingAs($student->fresh(), 'sanctum')
            ->getJson('/api/v1/scholarship-results')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.mahasiswa.nim', '2210421001');

        $this->assertNotNull($own->json('data.0.selection_status'));

        // Staf melihat seluruh pendaftar, dan filter status mempersempit ke
        // kandidat terverifikasi yang dinilai oleh assessment.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAsAdmin()
            ->getJson('/api/v1/scholarship-results')
            ->assertOk()
            ->assertJsonPath('meta.total', 11);

        $this->actingAsAdmin()
            ->getJson('/api/v1/scholarship-results?status=approved')
            ->assertOk()
            ->assertJsonPath('meta.total', 8);
    }

    public function test_demo_assessment_seeder_is_idempotent(): void
    {
        Storage::fake('local');

        $this->seed();

        $scheme = ScholarshipScheme::query()->where('code', 'PRESTASI')->firstOrFail();
        $countBefore = ScholarshipAssessment::query()->where('scheme_id', $scheme->id)->count();

        $this->seed(DemoAssessmentSeeder::class);

        $this->assertSame(
            $countBefore,
            ScholarshipAssessment::query()->where('scheme_id', $scheme->id)->count(),
        );
    }
}
