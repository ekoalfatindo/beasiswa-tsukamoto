<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\SchemeStatus;
use App\Models\ScholarshipScheme;
use App\Services\ScholarshipDss\SchemeService;
use Illuminate\Database\Seeder;

/**
 * Seeder skema demo "Beasiswa Prestasi & Kebutuhan Ekonomi" dengan
 * konfigurasi fuzzy lengkap: kriteria, variabel, membership function,
 * rule base, dan kuota per fakultas.
 */
class ScholarshipSchemeSeeder extends Seeder
{
    public function run(): void
    {
        // Skema demo dibuat idempotent: kolom inti diperbarui bila seeder
        // dijalankan ulang, tanpa membuat skema duplikat. Status tidak ikut
        // ditimpa agar riwayat assessment/seleksi tidak mundur.
        $scheme = ScholarshipScheme::firstOrCreate(
            ['code' => 'PRESTASI'],
            [
                'name' => 'Beasiswa Prestasi & Kebutuhan Ekonomi 2025/2026',
                'description' => 'Beasiswa untuk mahasiswa berprestasi dengan pertimbangan kondisi ekonomi keluarga.',
                'academic_year' => '2025/2026',
                'period_start' => '2025-07-01',
                'period_end' => '2026-06-30',
                'registration_start' => now()->subDays(30)->toDateString(),
                'registration_end' => now()->addDays(60)->toDateString(),
                // Kuota demo 5 penerima + 1 cadangan. Dengan kuota fakultas
                // 2/1/1/1, hasil assessment resmi menghasilkan tepat 5 penerima
                // yang benar-benar berasal dari perhitungan sistem.
                'quota' => 5,
                'reserve_count' => 1,
                'requires_verification' => true,
                'status' => 'draft',
                'requirements' => 'IPK minimal 2.75, aktif sebagai mahasiswa, dan mengunggah transkrip nilai.',
                'ranking_policy' => ['field' => 'score', 'direction' => 'desc'],
                'tie_breaker_policy' => [
                    ['field' => 'ipk', 'direction' => 'desc'],
                    ['field' => 'semester', 'direction' => 'desc'],
                    ['field' => 'submitted_at', 'direction' => 'asc'],
                ],
            ],
        );

        if (! $scheme->wasRecentlyCreated) {
            $scheme->update([
                'name' => 'Beasiswa Prestasi & Kebutuhan Ekonomi 2025/2026',
                'description' => 'Beasiswa untuk mahasiswa berprestasi dengan pertimbangan kondisi ekonomi keluarga.',
                'academic_year' => '2025/2026',
                'period_start' => '2025-07-01',
                'period_end' => '2026-06-30',
                'registration_start' => now()->subDays(30)->toDateString(),
                'registration_end' => now()->addDays(60)->toDateString(),
                'quota' => 5,
                'reserve_count' => 1,
                'requires_verification' => true,
                'requirements' => 'IPK minimal 2.75, aktif sebagai mahasiswa, dan mengunggah transkrip nilai.',
                'ranking_policy' => ['field' => 'score', 'direction' => 'desc'],
                'tie_breaker_policy' => [
                    ['field' => 'ipk', 'direction' => 'desc'],
                    ['field' => 'semester', 'direction' => 'desc'],
                    ['field' => 'submitted_at', 'direction' => 'asc'],
                ],
            ]);
        }

        // Jangan duplikasi bila konfigurasi sudah pernah di-seed.
        if ($scheme->criteria()->exists()) {
            $this->ensureLockedVersionMatchesQuota($scheme);
            $this->ensureDemoRegistrationOpen($scheme);

            return;
        }

        // ---------- Kriteria ----------
        $cIpk = $scheme->criteria()->create([
            'code' => 'ipk', 'name' => 'IPK Kumulatif', 'data_type' => 'decimal',
            'unit' => 'skala 4', 'min_value' => 0, 'max_value' => 4,
            'source' => 'mahasiswa', 'is_required' => true, 'is_active' => true,
            'sort_order' => 1, 'is_fuzzy_input' => true,
            'is_eligibility_filter' => true, 'visible_to_student' => true,
        ]);
        $cIncome = $scheme->criteria()->create([
            'code' => 'penghasilan_ortu', 'name' => 'Penghasilan Orang Tua', 'data_type' => 'currency',
            'unit' => 'rupiah', 'source' => 'mahasiswa', 'is_required' => true,
            'is_active' => true, 'sort_order' => 2, 'is_fuzzy_input' => true,
            'visible_to_student' => true,
        ]);
        $cSemester = $scheme->criteria()->create([
            'code' => 'semester', 'name' => 'Semester Aktif', 'data_type' => 'integer',
            'unit' => 'semester', 'source' => 'mahasiswa', 'is_required' => true,
            'is_active' => true, 'sort_order' => 3, 'is_fuzzy_input' => false,
            'is_eligibility_filter' => true, 'visible_to_student' => true,
        ]);
        $cTranscript = $scheme->criteria()->create([
            'code' => 'transkrip', 'name' => 'Transkrip Nilai', 'data_type' => 'category',
            'input_type' => 'select', 'source' => 'application', 'is_required' => true,
            'is_active' => true, 'sort_order' => 4, 'requires_document' => true,
            'visible_to_student' => true,
            'category_options' => [
                ['value' => 'lengkap', 'label' => 'Transkrip lengkap & sah'],
                ['value' => 'belum', 'label' => 'Belum diunggah'],
            ],
        ]);

        // ---------- Variabel fuzzy ----------
        $ipk = $scheme->variables()->create([
            'criteria_id' => $cIpk->id, 'code' => 'ipk', 'name' => 'IPK', 'role' => 'input',
            'data_type' => 'decimal', 'domain_min' => 0, 'domain_max' => 4,
            'unit' => 'skala 4', 'is_active' => true, 'sort_order' => 1,
        ]);
        $income = $scheme->variables()->create([
            'criteria_id' => $cIncome->id, 'code' => 'penghasilan', 'name' => 'Penghasilan Ortu (juta Rp)',
            'role' => 'input', 'data_type' => 'decimal', 'domain_min' => 0, 'domain_max' => 20,
            'unit' => 'juta rupiah', 'normalization' => 'millions',
            'is_active' => true, 'sort_order' => 2,
        ]);
        $output = $scheme->variables()->create([
            'code' => 'prioritas', 'name' => 'Prioritas Penerima', 'role' => 'output',
            'data_type' => 'decimal', 'domain_min' => 0, 'domain_max' => 100,
            'is_active' => true, 'sort_order' => 1,
        ]);

        // ---------- Membership functions ----------
        // IPK
        $ipk->membershipFunctions()->createMany([
            ['code' => 'rendah', 'label' => 'Rendah (< 2.75)', 'type' => 'linear_down', 'parameters' => ['a' => 2.0, 'b' => 2.75], 'sort_order' => 1],
            ['code' => 'sedang', 'label' => 'Sedang (2.75–3.25)', 'type' => 'trapezoidal', 'parameters' => ['a' => 2.5, 'b' => 2.75, 'c' => 3.0, 'd' => 3.25], 'sort_order' => 2],
            ['code' => 'tinggi', 'label' => 'Tinggi (> 3.25)', 'type' => 'linear_up', 'parameters' => ['a' => 3.0, 'b' => 3.75], 'sort_order' => 3],
        ]);
        // Penghasilan (juta)
        $income->membershipFunctions()->createMany([
            ['code' => 'rendah', 'label' => 'Rendah (< 3jt)', 'type' => 'linear_down', 'parameters' => ['a' => 2.0, 'b' => 4.0], 'sort_order' => 1],
            ['code' => 'sedang', 'label' => 'Sedang (3–8jt)', 'type' => 'trapezoidal', 'parameters' => ['a' => 3.0, 'b' => 4.0, 'c' => 6.0, 'd' => 8.0], 'sort_order' => 2],
            ['code' => 'tinggi', 'label' => 'Tinggi (> 8jt)', 'type' => 'linear_up', 'parameters' => ['a' => 7.0, 'b' => 10.0], 'sort_order' => 3],
        ]);
        // Output prioritas — WAJIB monoton untuk inverse Tsukamoto
        $outRendah = $output->membershipFunctions()->create([
            'code' => 'rendah', 'label' => 'Rendah', 'type' => 'linear_down',
            'parameters' => ['a' => 30.0, 'b' => 70.0], 'sort_order' => 1,
        ]);
        $outSedang = $output->membershipFunctions()->create([
            'code' => 'sedang', 'label' => 'Sedang', 'type' => 'linear_down',
            'parameters' => ['a' => 40.0, 'b' => 80.0], 'sort_order' => 2,
        ]);
        $outTinggi = $output->membershipFunctions()->create([
            'code' => 'tinggi', 'label' => 'Tinggi', 'type' => 'linear_up',
            'parameters' => ['a' => 50.0, 'b' => 95.0], 'sort_order' => 3,
        ]);

        // ---------- Rule base ----------
        $rules = [
            // IPK tinggi + penghasilan rendah → prioritas tinggi
            ['code' => 'R01', 'name' => 'IPK tinggi & ekonomi rendah', 'operator' => 'AND', 'output' => $outTinggi, 'conditions' => [
                [$ipk, 'tinggi'], [$income, 'rendah'],
            ]],
            // IPK tinggi + ekonomi sedang → prioritas tinggi
            ['code' => 'R02', 'name' => 'IPK tinggi & ekonomi sedang', 'operator' => 'AND', 'output' => $outTinggi, 'conditions' => [
                [$ipk, 'tinggi'], [$income, 'sedang'],
            ]],
            // IPK sedang + ekonomi rendah → prioritas tinggi
            ['code' => 'R03', 'name' => 'IPK sedang & ekonomi rendah', 'operator' => 'AND', 'output' => $outTinggi, 'conditions' => [
                [$ipk, 'sedang'], [$income, 'rendah'],
            ]],
            // IPK sedang + ekonomi sedang → prioritas sedang
            ['code' => 'R04', 'name' => 'IPK sedang & ekonomi sedang', 'operator' => 'AND', 'output' => $outSedang, 'conditions' => [
                [$ipk, 'sedang'], [$income, 'sedang'],
            ]],
            // IPK tinggi + ekonomi tinggi → prioritas sedang
            ['code' => 'R05', 'name' => 'IPK tinggi & ekonomi tinggi', 'operator' => 'AND', 'output' => $outSedang, 'conditions' => [
                [$ipk, 'tinggi'], [$income, 'tinggi'],
            ]],
            // IPK rendah + ekonomi rendah → prioritas sedang
            ['code' => 'R06', 'name' => 'IPK rendah & ekonomi rendah', 'operator' => 'AND', 'output' => $outSedang, 'conditions' => [
                [$ipk, 'rendah'], [$income, 'rendah'],
            ]],
            // IPK sedang + ekonomi tinggi → prioritas rendah
            ['code' => 'R07', 'name' => 'IPK sedang & ekonomi tinggi', 'operator' => 'AND', 'output' => $outRendah, 'conditions' => [
                [$ipk, 'sedang'], [$income, 'tinggi'],
            ]],
            // IPK rendah + ekonomi sedang/tinggi → prioritas rendah
            ['code' => 'R08', 'name' => 'IPK rendah & ekonomi tidak rendah', 'operator' => 'OR', 'output' => $outRendah, 'conditions' => [
                [$ipk, 'rendah'], [$income, 'sedang'],
            ]],
            ['code' => 'R09', 'name' => 'IPK rendah & ekonomi tinggi', 'operator' => 'AND', 'output' => $outRendah, 'conditions' => [
                [$ipk, 'rendah'], [$income, 'tinggi'],
            ]],
        ];

        foreach ($rules as $i => $rule) {
            $model = $scheme->rules()->create([
                'code' => $rule['code'],
                'name' => $rule['name'],
                'operator' => $rule['operator'],
                'output_membership_function_id' => $rule['output']->id,
                'priority' => $i + 1,
                'is_active' => true,
                'version' => 1,
            ]);

            foreach ($rule['conditions'] as $j => [$variable, $mfCode]) {
                $mf = $variable->membershipFunctions()->where('code', $mfCode)->firstOrFail();
                $model->conditions()->create([
                    'fuzzy_variable_id' => $variable->id,
                    'fuzzy_membership_function_id' => $mf->id,
                    'sort_order' => $j,
                ]);
            }
        }

        // Kuota per fakultas (total 5, konsisten dengan kuota skema).
        $scheme->quotas()->createMany([
            ['scope' => 'fakultas', 'scope_value' => 'Fakultas Teknik', 'quota' => 2],
            ['scope' => 'fakultas', 'scope_value' => 'Fakultas Ekonomi', 'quota' => 1],
            ['scope' => 'fakultas', 'scope_value' => 'Fakultas Ilmu Sosial', 'quota' => 1],
            ['scope' => 'fakultas', 'scope_value' => 'Fakultas Kedokteran', 'quota' => 1],
        ]);

        // ---------- Lifecycle versi & status ----------
        // Data demo langsung siap dipakai: konfigurasi disimpan sebagai versi,
        // disetujui + dikunci, lalu pendaftaran dibuka. Mahasiswa demo dapat
        // langsung mendaftar; assessment resmi dapat dijalankan kapan pun
        // karena versi locked sudah tersedia.
        $schemeService = app(SchemeService::class);

        $version = $schemeService->createVersion($scheme, 'Konfigurasi awal data demo');
        $schemeService->approveVersion($version, 'Persetujuan data demo');
        $schemeService->lockVersion($version, 'Kunci konfigurasi data demo');

        foreach (['configuration', 'ready_for_simulation', 'simulation', 'approved', 'open_registration'] as $target) {
            $schemeService->transition($scheme->fresh(), $target, 'Setup data demo');
        }
    }

    /**
     * Pastikan versi konfigurasi locked/approved terbaru memakai kuota yang
     * sama dengan skema live. Bila berbeda (mis. database lama dengan kuota
     * 50), buat versi baru agar assessment resmi memakai kuota demo yang benar.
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
        $version = $service->createVersion($scheme, 'Sinkronisasi kuota data demo');
        $service->approveVersion($version, 'Persetujuan data demo');
        $service->lockVersion($version, 'Kunci konfigurasi data demo');
    }

    /**
     * Portal mahasiswa hanya menampilkan skema berstatus open_registration.
     * Selama belum ada assessment resmi, status demo dipulihkan agar alur
     * pendaftaran mahasiswa dapat diuji ulang kapan pun.
     */
    private function ensureDemoRegistrationOpen(ScholarshipScheme $scheme): void
    {
        $current = $scheme->status instanceof SchemeStatus
            ? $scheme->status
            : SchemeStatus::tryFrom((string) $scheme->status);

        if ($current === SchemeStatus::OpenRegistration || $scheme->assessments()->exists()) {
            return;
        }

        $scheme->update(['status' => SchemeStatus::OpenRegistration->value]);
    }
}
