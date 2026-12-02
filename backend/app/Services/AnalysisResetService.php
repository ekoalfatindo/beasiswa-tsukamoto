<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AuditLog;
use App\Models\ScholarshipDocument;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Reset data analisis beasiswa: menghapus data mahasiswa, penilaian, dan hasil
 * perhitungan agar seleksi baru dimulai dari kondisi bersih.
 *
 * Konfigurasi metode (skema, kriteria, variabel fuzzy, membership function,
 * rules, kuota, versi skema) serta akun staf TIDAK dihapus.
 */
final class AnalysisResetService
{
    /**
     * Urutan hapus dari tabel dependen ke tabel induk agar tidak melanggar
     * foreign key dan tidak menyisakan orphan record.
     *
     * @var array<int, string>
     */
    private const TABLES = [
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

    /**
     * Tabel konfigurasi yang harus tetap utuh setelah reset. Dipakai untuk
     * pengaman tambahan pada pengujian dan audit.
     *
     * @var array<int, string>
     */
    public const PRESERVED_TABLES = [
        'scholarship_schemes',
        'scholarship_scheme_versions',
        'scholarship_criteria',
        'fuzzy_variables',
        'fuzzy_membership_functions',
        'fuzzy_rules',
        'fuzzy_rule_conditions',
        'scholarship_quotas',
        'roles',
        'permissions',
        'users',
    ];

    /**
     * Ringkasan jumlah data yang akan dihapus, dipakai untuk dialog konfirmasi.
     *
     * @return array<string, int>
     */
    public function preview(): array
    {
        $counts = [];

        foreach (self::TABLES as $table) {
            $counts[$table] = DB::table($table)->count();
        }

        $counts['linked_student_accounts'] = User::query()
            ->whereNotNull('mahasiswa_id')
            ->count();

        return $counts;
    }

    /**
     * Jalankan reset di dalam satu transaksi. Berkas dokumen baru dihapus
     * setelah transaksi sukses agar data dan berkas tidak pernah berbeda.
     *
     * @return array<string, int>
     */
    public function reset(User $actor): array
    {
        $counts = $this->preview();
        $documentPaths = ScholarshipDocument::query()->pluck('file_path')->all();

        $studentAccounts = DB::transaction(function () use ($counts, $actor): array {
            $students = User::query()
                ->whereNotNull('mahasiswa_id')
                ->with('roles')
                ->get();

            $deleted = 0;
            $unlinked = 0;

            foreach ($students as $student) {
                $roles = $student->roles->pluck('name')->all();

                // Akun portal mahasiswa ikut dihapus; akun staf yang kebetulan
                // terhubung ke data mahasiswa hanya dilepas tautannya.
                if (array_diff($roles, ['Mahasiswa']) === []) {
                    $student->tokens()->delete();
                    $student->syncRoles([]);
                    $student->delete();
                    $deleted++;

                    continue;
                }

                $student->forceFill(['mahasiswa_id' => null])->save();
                $unlinked++;
            }

            foreach (self::TABLES as $table) {
                if ($counts[$table] > 0) {
                    DB::table($table)->delete();
                }
            }

            $summary = array_merge($counts, [
                'student_accounts_deleted' => $deleted,
                'student_accounts_unlinked' => $unlinked,
            ]);

            AuditLog::create([
                'user_id' => $actor->id,
                'action' => 'analysis.reset',
                'entity_type' => 'analysis',
                'entity_id' => null,
                'before_data' => $counts,
                'after_data' => $summary,
                'reason' => 'Administrator memulai sesi analisis baru.',
                'ip_address' => request()->ip(),
                'created_at' => now(),
            ]);

            return $summary;
        });

        $this->purgeDocumentFiles($documentPaths);

        return $studentAccounts;
    }

    /**
     * @param  array<int, string>  $paths
     */
    private function purgeDocumentFiles(array $paths): void
    {
        $disk = Storage::disk('local');

        if ($paths !== []) {
            $disk->delete($paths);
        }

        // Bersihkan sisa direktori per-aplikasi bila masih ada.
        $disk->deleteDirectory('scholarship-documents');
    }
}
