<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\SelectionStatus;
use App\Models\ScholarshipAssessment;
use App\Models\ScholarshipScheme;
use App\Services\ScholarshipDss\AssessmentService;
use App\Services\ScholarshipDss\SchemeService;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Menjalankan assessment resmi Fuzzy Tsukamoto untuk data demo sehingga
 * penerima beasiswa benar-benar berasal dari perhitungan sistem (bukan status
 * manual). Dengan konfigurasi demo:
 *
 * - 8 pendaftar terverifikasi (approved) menjadi kandidat.
 * - Kuota skema 5 + 1 cadangan, kuota fakultas 2/1/1/1.
 * - Hasil: tepat 5 kandidat berstatus "recommended" (penerima), 1 cadangan,
 *   sisanya tidak lolos — ditentukan oleh ranking skor dan alokasi kuota.
 *
 * Seeder idempotent: bila assessment resmi sudah pernah dibuat, tidak
 * dijalankan ulang.
 */
class DemoAssessmentSeeder extends Seeder
{
    public function run(): void
    {
        $scheme = ScholarshipScheme::query()->where('code', 'PRESTASI')->first();

        if ($scheme === null) {
            return;
        }

        if (ScholarshipAssessment::query()->where('scheme_id', $scheme->id)->exists()) {
            return;
        }

        if ($scheme->applications()->where('status', 'approved')->doesntExist()) {
            return;
        }

        $this->ensureLockedVersionMatchesQuota($scheme);

        $assessment = app(AssessmentService::class)->run($scheme);

        $recommended = $assessment->rankings()
            ->where('status', SelectionStatus::Recommended->value)
            ->count();

        if ($recommended !== 5) {
            throw new RuntimeException(
                "Data demo tidak konsisten: assessment menghasilkan {$recommended} penerima, "
                .'seharusnya 5. Periksa kuota skema/fakultas dan data kandidat.'
            );
        }
    }

    /**
     * Assessment resmi memakai snapshot versi locked. Bila versi locked
     * terbaru masih memakai kuota lama (mis. 50), buat versi baru yang
     * mencerminkan kuota demo agar hasil seleksi konsisten.
     */
    private function ensureLockedVersionMatchesQuota(ScholarshipScheme $scheme): void
    {
        $latest = $scheme->versions()
            ->whereIn('status', ['locked', 'approved'])
            ->orderByDesc('id')
            ->first();

        $snapshotQuota = (int) ($latest?->configuration['scheme']['quota'] ?? 0);

        if ($latest !== null && $snapshotQuota === (int) $scheme->quota) {
            return;
        }

        $service = app(SchemeService::class);
        $version = $service->createVersion($scheme, 'Konfigurasi data demo untuk assessment');
        $service->approveVersion($version, 'Persetujuan data demo');
        $service->lockVersion($version, 'Kunci konfigurasi data demo');
    }
}
