<?php

declare(strict_types=1);

namespace App\Services\ScholarshipDss;

use App\Enums\SchemeStatus;
use App\Models\ScholarshipScheme;
use App\Models\ScholarshipSchemeVersion;
use App\Services\ScholarshipDss\FuzzyEngine\RuleValidationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pengelolaan skema beasiswa + configuration versioning.
 *
 * Setiap perubahan konfigurasi fuzzy yang akan dipakai assessment resmi
 * menghasilkan ScholarshipSchemeVersion baru (snapshot + checksum).
 * Versi yang sudah approved/locked tidak pernah diubah.
 */
final class SchemeService
{
    public function __construct(
        private readonly ConfigurationResolver $resolver,
        private readonly AuditTrailService $audit,
    ) {}

    /**
     * Transisi status skema sesuai workflow yang diizinkan.
     */
    private const TRANSITIONS = [
        'draft' => ['configuration'],
        'configuration' => ['ready_for_simulation', 'draft'],
        'ready_for_simulation' => ['simulation', 'configuration'],
        'simulation' => ['approved', 'configuration'],
        'approved' => ['open_registration'],
        'open_registration' => ['registration_closed'],
        'registration_closed' => ['administrative_verification'],
        'administrative_verification' => ['assessment'],
        'assessment' => ['ranking'],
        'ranking' => ['committee_review'],
        'committee_review' => ['finalized'],
        'finalized' => ['published'],
    ];

    public function create(array $data): ScholarshipScheme
    {
        $scheme = ScholarshipScheme::create($data + ['status' => SchemeStatus::Draft->value]);
        $this->audit->log('scheme.created', $scheme, null, $scheme->getAttributes());

        return $scheme;
    }

    public function update(ScholarshipScheme $scheme, array $data): ScholarshipScheme
    {
        $before = $scheme->getAttributes();
        $scheme->update($data);
        $this->audit->log('scheme.updated', $scheme, $before, $scheme->fresh()->getAttributes());

        return $scheme->fresh();
    }

    public function transition(ScholarshipScheme $scheme, string $target, ?string $reason = null): ScholarshipScheme
    {
        $current = $scheme->status instanceof SchemeStatus ? $scheme->status->value : (string) $scheme->status;
        $allowed = self::TRANSITIONS[$current] ?? [];

        if (! in_array($target, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => "Transisi status dari '{$current}' ke '{$target}' tidak diizinkan.",
            ]);
        }

        // Assessment resmi mensyaratkan versi konfigurasi approved/locked.
        if (in_array($target, ['administrative_verification', 'assessment'], true)) {
            $this->assertHasApprovedVersion($scheme);
        }

        $before = $scheme->getAttributes();
        $scheme->update(['status' => $target]);
        $this->audit->log('scheme.status_changed', $scheme, $before, $scheme->fresh()->getAttributes(), $reason);

        return $scheme->fresh();
    }

    /**
     * Buat versi konfigurasi baru dari state saat ini (draft).
     */
    public function createVersion(ScholarshipScheme $scheme, ?string $notes = null): ScholarshipSchemeVersion
    {
        $snapshot = $this->resolver->snapshotFromScheme($scheme);

        $lastVersion = $scheme->versions()->orderByDesc('id')->value('version');
        $next = $this->nextVersionNumber($lastVersion);

        return DB::transaction(function () use ($scheme, $snapshot, $next, $notes) {
            $version = $scheme->versions()->create([
                'version' => $next,
                'status' => 'draft',
                'configuration' => $snapshot,
                'checksum' => ConfigurationResolver::checksum($snapshot),
                'notes' => $notes,
            ]);

            $scheme->update(['current_version' => $next]);
            $this->audit->log('scheme_version.created', $version, null, [
                'version' => $next,
                'checksum' => $version->checksum,
            ]);

            return $version;
        });
    }

    /**
     * Setujui versi konfigurasi (harus valid / hanya warning).
     *
     * FIX BUG-009: Validasi dilakukan terhadap snapshot versi yang diajukan,
     * bukan terhadap state live skema saat ini. Hal ini memastikan bahwa
     * perubahan konfigurasi setelah versi dibuat tidak mempengaruhi persetujuan.
     */
    public function approveVersion(ScholarshipSchemeVersion $version, ?string $reason = null): ScholarshipSchemeVersion
    {
        if (! in_array($version->status, ['draft'], true)) {
            throw ValidationException::withMessages([
                'version' => "Versi {$version->version} tidak dapat disetujui dari status '{$version->status}'.",
            ]);
        }

        // Validasi terhadap snapshot versi, bukan state live skema.
        $engineConfig = $this->resolver->engineConfigFromSnapshot($version->configuration);
        $validation = app(RuleValidationService::class)->validate($engineConfig);

        if ($validation['status'] === 'invalid') {
            throw ValidationException::withMessages([
                'version' => 'Konfigurasi tidak valid: '.collect($validation['issues'])
                    ->where('severity', 'error')->pluck('message')->implode(' | '),
            ]);
        }

        $before = $version->getAttributes();
        $version->update([
            'status' => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);
        $this->audit->log('scheme_version.approved', $version, $before, $version->fresh()->getAttributes(), $reason);

        return $version->fresh();
    }

    /**
     * Kunci versi — tidak dapat diubah lagi. Assessment resmi memakai versi locked.
     */
    public function lockVersion(ScholarshipSchemeVersion $version, ?string $reason = null): ScholarshipSchemeVersion
    {
        if ($version->status !== 'approved') {
            throw ValidationException::withMessages([
                'version' => 'Hanya versi approved yang dapat dikunci.',
            ]);
        }

        $before = $version->getAttributes();
        $version->update(['status' => 'locked', 'locked_at' => now()]);
        $this->audit->log('scheme_version.locked', $version, $before, $version->fresh()->getAttributes(), $reason);

        return $version->fresh();
    }

    public function getApprovedVersion(ScholarshipScheme $scheme): ?ScholarshipSchemeVersion
    {
        return $scheme->versions()
            ->whereIn('status', ['approved', 'locked'])
            ->orderByDesc('id')
            ->first();
    }

    private function assertHasApprovedVersion(ScholarshipScheme $scheme): void
    {
        if ($this->getApprovedVersion($scheme) === null) {
            throw ValidationException::withMessages([
                'version' => 'Skema belum memiliki versi konfigurasi approved/locked.',
            ]);
        }
    }

    private function nextVersionNumber(?string $last): string
    {
        if ($last === null || ! preg_match('/^(\d+)\.(\d+)$/', $last, $m)) {
            return '1.0';
        }

        return ($m[1] + 1).'.0';
    }
}
