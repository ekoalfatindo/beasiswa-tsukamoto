<?php

declare(strict_types=1);

namespace App\Services\ScholarshipDss;

use App\Enums\ApplicationStatus;
use App\Enums\SchemeStatus;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipScheme;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pengelolaan aplikasi/pendaftaran beasiswa mahasiswa (portal + admin).
 */
final class ApplicationService
{
    public function __construct(private readonly AuditTrailService $audit) {}

    public function openSchemesForStudent(): Collection
    {
        return ScholarshipScheme::query()
            ->where('status', SchemeStatus::OpenRegistration->value)
            ->orderBy('name')
            ->get();
    }

    /**
     * Buat atau ambil draft aplikasi mahasiswa untuk sebuah skema.
     */
    public function getOrCreateDraft(ScholarshipScheme $scheme, int $mahasiswaId): ScholarshipApplication
    {
        $this->assertRegistrationOpen($scheme);

        return ScholarshipApplication::firstOrCreate(
            ['scheme_id' => $scheme->id, 'mahasiswa_id' => $mahasiswaId],
            [
                'application_number' => $this->generateNumber($scheme),
                'status' => ApplicationStatus::Draft->value,
            ],
        );
    }

    /**
     * Simpan nilai kriteria aplikasi (dynamic form per skema).
     *
     * @param  array<int, array{criteria_id: int, value_numeric?: float|null, value_text?: string|null, value_category?: string|null}>  $values
     */
    public function saveValues(ScholarshipApplication $application, array $values): ScholarshipApplication
    {
        $this->assertEditable($application);

        // Semua criteria_id harus milik skema aplikasi ini — mencegah nilai
        // kriteria skema lain tercatat pada aplikasi ini.
        $validCriterionIds = $application->scheme
            ->criteria()->whereIn('id', collect($values)->pluck('criteria_id')->all())
            ->pluck('id')->all();

        $invalid = collect($values)->pluck('criteria_id')
            ->diff($validCriterionIds)->unique()->values();
        if ($invalid->isNotEmpty()) {
            throw ValidationException::withMessages([
                'values' => 'Kriteria tidak dikenal untuk skema ini: '.$invalid->implode(', '),
            ]);
        }

        DB::transaction(function () use ($application, $values) {
            foreach ($values as $value) {
                $application->values()->updateOrCreate(
                    ['criteria_id' => $value['criteria_id']],
                    [
                        'value_numeric' => $value['value_numeric'] ?? null,
                        'value_text' => $value['value_text'] ?? null,
                        'value_category' => $value['value_category'] ?? null,
                    ],
                );
            }
        });

        return $application->fresh('values');
    }

    public function submit(ScholarshipApplication $application): ScholarshipApplication
    {
        $this->assertEditable($application);
        $scheme = $application->scheme;

        // Validasi kelengkapan nilai wajib.
        $criteria = $scheme->criteria()->where('is_active', true)->get()
            ->map(fn ($c) => [
                'id' => $c->id, 'code' => $c->code, 'is_required' => $c->is_required,
                'is_active' => $c->is_active, 'data_type' => $c->data_type,
                'source' => $c->source,
            ])->all();

        $resolver = app(InputResolver::class);
        $errors = $resolver->requiredInputErrors($application, $criteria);
        if ($errors !== []) {
            throw ValidationException::withMessages(['values' => $errors]);
        }

        // Validasi dokumen wajib.
        $requiredDocs = $scheme->criteria()->where('requires_document', true)->where('is_active', true)->get();
        if ($requiredDocs->isNotEmpty()) {
            $uploadedTypes = $application->documents()->pluck('document_type')->all();
            $missing = $requiredDocs->reject(fn ($c) => in_array($c->code, $uploadedTypes, true));
            if ($missing->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'documents' => 'Dokumen wajib belum diunggah: '.$missing->pluck('name')->implode(', '),
                ]);
            }
        }

        $before = $application->getAttributes();
        $application->update([
            'status' => ApplicationStatus::Submitted->value,
            'submitted_at' => now(),
        ]);
        $this->audit->log('application.submitted', $application, $before, $application->fresh()->getAttributes());

        return $application->fresh();
    }

    public function withdraw(ScholarshipApplication $application): ScholarshipApplication
    {
        if (! in_array($application->status, [ApplicationStatus::Draft, ApplicationStatus::Submitted, ApplicationStatus::RevisionRequired], true)) {
            throw ValidationException::withMessages(['status' => 'Aplikasi tidak dapat ditarik pada status ini.']);
        }

        $before = $application->getAttributes();
        $application->update(['status' => ApplicationStatus::Draft->value]);
        $this->audit->log('application.withdrawn', $application, $before, $application->fresh()->getAttributes());

        return $application->fresh();
    }

    public function verify(ScholarshipApplication $application, bool $approved, ?string $notes = null, ?string $reason = null): ScholarshipApplication
    {
        if (! in_array($application->status, [ApplicationStatus::Submitted, ApplicationStatus::UnderVerification, ApplicationStatus::RevisionRequired], true)) {
            throw ValidationException::withMessages(['status' => 'Status aplikasi tidak memungkinkan verifikasi.']);
        }

        $target = $approved ? ApplicationStatus::Approved : ApplicationStatus::RevisionRequired;

        $before = $application->getAttributes();
        $application->update([
            'status' => $target->value,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
            'verification_notes' => $notes,
        ]);
        $this->audit->log('application.verified', $application, $before, $application->fresh()->getAttributes(), $reason);

        return $application->fresh();
    }

    public function reject(ScholarshipApplication $application, string $reason): ScholarshipApplication
    {
        if (! in_array($application->status, [ApplicationStatus::Submitted, ApplicationStatus::UnderVerification], true)) {
            throw ValidationException::withMessages(['status' => 'Status aplikasi tidak memungkinkan penolakan.']);
        }

        $before = $application->getAttributes();
        $application->update([
            'status' => ApplicationStatus::Rejected->value,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
            'verification_notes' => $reason,
        ]);
        $this->audit->log('application.rejected', $application, $before, $application->fresh()->getAttributes(), $reason);

        return $application->fresh();
    }

    private function assertEditable(ScholarshipApplication $application): void
    {
        if (! in_array($application->status, [ApplicationStatus::Draft, ApplicationStatus::RevisionRequired], true)) {
            throw ValidationException::withMessages([
                'status' => 'Aplikasi hanya dapat diubah pada status draft/perlu revisi.',
            ]);
        }
    }

    private function assertRegistrationOpen(ScholarshipScheme $scheme): void
    {
        $status = $scheme->status instanceof SchemeStatus ? $scheme->status : SchemeStatus::tryFrom((string) $scheme->status);
        if ($status !== SchemeStatus::OpenRegistration) {
            throw ValidationException::withMessages([
                'scheme' => 'Pendaftaran untuk skema ini sedang tidak dibuka.',
            ]);
        }

        $today = now()->toDateString();
        if ($scheme->registration_start && $today < $scheme->registration_start->toDateString()) {
            throw ValidationException::withMessages(['scheme' => 'Pendaftaran belum dibuka.']);
        }
        if ($scheme->registration_end && $today > $scheme->registration_end->toDateString()) {
            throw ValidationException::withMessages(['scheme' => 'Periode pendaftaran sudah ditutup.']);
        }
    }

    private function generateNumber(ScholarshipScheme $scheme): string
    {
        $year = now()->format('y');
        $count = ScholarshipApplication::where('scheme_id', $scheme->id)->count() + 1;

        return sprintf('APP-%s-%s-%04d', $scheme->code, $year, $count);
    }
}
