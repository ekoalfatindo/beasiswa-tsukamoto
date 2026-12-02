<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ApplicationStatus;
use App\Enums\DocumentStatus;
use App\Models\Mahasiswa;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipDocument;
use App\Models\ScholarshipScheme;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Data demo aplikasi beasiswa: 8 pendaftar dengan status beragam
 * (approved / submitted / draft) lengkap dengan nilai kategori dan
 * dokumen transkrip yang benar-benar tersimpan di private disk,
 * sehingga alur verifikasi hingga assessment resmi dapat langsung diuji.
 */
class DemoApplicationSeeder extends Seeder
{
    public function run(): void
    {
        $scheme = ScholarshipScheme::query()->where('code', 'PRESTASI')->first();
        if ($scheme === null) {
            return;
        }

        // Idempotent: lewati bila data aplikasi demo sudah ada.
        if ($scheme->applications()->exists()) {
            return;
        }

        $verifier = User::query()->where('email', 'verifikator@tsukamoto.test')->first();

        $transkrip = $scheme->criteria()->where('code', 'transkrip')->firstOrFail();

        // nim => status akhir aplikasi
        $targets = [
            '2210421001' => 'approved',  // Ahmad Fauzi  — profil juara
            '2210421002' => 'approved',  // Budi Santoso  — menengah
            '2210421003' => 'approved',  // Citra Lestari
            '2210111001' => 'approved',  // Farhan Maulana
            '2210111003' => 'approved',  // Hendra Wijaya
            '2210321001' => 'approved',  // Kartika Dewi
            '2210451001' => 'approved',  // Putri Utami
            '2210451003' => 'approved',  // Siti Aminah
            '2210421004' => 'submitted', // Dwi Ramadhan — menunggu verifikasi
            '2210321004' => 'submitted', // Nadia Rahmawati
            '2210111002' => 'draft',     // Gita Anggraini — masih draft
        ];

        $sequence = 0;

        foreach ($targets as $nim => $targetStatus) {
            $mahasiswa = Mahasiswa::query()->where('nim', $nim)->first();
            if ($mahasiswa === null) {
                continue;
            }

            $sequence++;

            $application = ScholarshipApplication::create([
                'scheme_id' => $scheme->id,
                'mahasiswa_id' => $mahasiswa->id,
                'application_number' => sprintf('APP-%s-%s-%04d', $scheme->code, now()->format('y'), $sequence),
                'status' => ApplicationStatus::Draft->value,
            ]);

            // Nilai kriteria aplikasi (kategori transkrip).
            $application->values()->create([
                'criteria_id' => $transkrip->id,
                'value_category' => 'lengkap',
            ]);

            // Dokumen transkrip — file PDF kecil yang benar-benar ada,
            // sehingga unduh/preview berfungsi saat pengujian.
            $dir = "scholarship-documents/{$application->id}";
            Storage::disk('local')->makeDirectory($dir);
            $path = "{$dir}/transkrip-{$mahasiswa->nim}.pdf";
            Storage::disk('local')->put($path, $this->dummyPdf($mahasiswa));

            $docStatus = $targetStatus === 'draft'
                ? DocumentStatus::Pending->value
                : ($targetStatus === 'submitted' ? DocumentStatus::UnderReview->value : DocumentStatus::Verified->value);

            $document = ScholarshipDocument::create([
                'application_id' => $application->id,
                'document_type' => 'transkrip',
                'original_name' => "transkrip-{$mahasiswa->nim}.pdf",
                'file_path' => $path,
                'mime_type' => 'application/pdf',
                'size' => (int) Storage::disk('local')->size($path),
                'status' => $docStatus,
                'verified_by' => $docStatus === DocumentStatus::Verified->value ? $verifier?->id : null,
                'verified_at' => $docStatus === DocumentStatus::Verified->value ? now() : null,
            ]);

            $document->verifications()->create([
                'status' => $docStatus,
                'notes' => 'Dokumen diunggah (data demo).',
                'verified_by' => $verifier?->id,
            ]);

            // Status akhir aplikasi.
            $final = match ($targetStatus) {
                'approved' => [ApplicationStatus::Submitted->value, now()],
                'submitted' => [ApplicationStatus::Submitted->value, now()],
                default => [ApplicationStatus::Draft->value, null],
            };

            $application->update([
                'status' => $final[0],
                'submitted_at' => $final[1],
                'verified_by' => $targetStatus === 'approved' ? $verifier?->id : null,
                'verified_at' => $targetStatus === 'approved' ? now() : null,
                'verification_notes' => $targetStatus === 'approved' ? 'Data demo: seluruh berkas lengkap dan valid.' : null,
            ]);

            if ($targetStatus === 'approved') {
                $application->update(['status' => ApplicationStatus::Approved->value]);
            }
        }
    }

    private function dummyPdf(Mahasiswa $mahasiswa): string
    {
        $content = "%PDF-1.4\n"
            ."1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n"
            ."2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n"
            ."3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n"
            ."4 0 obj\n<< /Length 120 >>\nstream\nBT /F1 16 Tf 72 770 Td (Transkrip Nilai - Data Demo) Tj 0 -30 Td /F1 12 Tf ({$mahasiswa->nama} / {$mahasiswa->nim}) Tj ET\nendstream\nendobj\n"
            ."5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n"
            ."trailer\n<< /Root 1 0 R /Size 6 >>\n%%EOF\n";

        return $content;
    }
}
