<?php

declare(strict_types=1);

namespace App\Services\ScholarshipDss;

use App\Enums\ApplicationStatus;
use App\Enums\SelectionStatus;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipAssessment;
use App\Models\ScholarshipScheme;
use App\Services\ScholarshipDss\FuzzyEngine\RuleValidationService;
use App\Services\ScholarshipDss\FuzzyEngine\TsukamotoInferenceService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Official Assessment — MODE B.
 *
 * Menjalankan inferensi Fuzzy Tsukamoto untuk kandidat eligible berdasarkan
 * snapshot konfigurasi versi locked, lalu ranking, klasifikasi, dan alokasi
 * kuota. Seluruh hasil disimpan immutable di scholarship_assessments +
 * results + rankings + quota_allocations.
 */
final class AssessmentService
{
    public function __construct(
        private readonly ConfigurationResolver $resolver,
        private readonly InputResolver $inputResolver,
        private readonly TsukamotoInferenceService $inference,
        private readonly RuleValidationService $validation,
        private readonly RankingService $ranking,
        private readonly QuotaAllocationService $quota,
        private readonly AuditTrailService $audit,
    ) {}

    /**
     * Jalankan official assessment untuk skema.
     */
    public function run(ScholarshipScheme $scheme, ?int $versionId = null): ScholarshipAssessment
    {
        $version = $versionId
            ? $scheme->versions()->findOrFail($versionId)
            : $scheme->versions()->where('status', 'locked')->orderByDesc('id')->first()
                ?? $scheme->versions()->where('status', 'approved')->orderByDesc('id')->first();

        // Versi eksplisit tetap wajib approved/locked — assessment resmi tidak
        // boleh berjalan di atas konfigurasi draft yang belum disetujui.
        if ($version === null
            || ! in_array((string) $version->status, ['approved', 'locked'], true)) {
            throw ValidationException::withMessages([
                'version' => 'Skema belum memiliki versi konfigurasi approved/locked.',
            ]);
        }

        $snapshot = $version->configuration;
        $engineConfig = $this->resolver->engineConfigFromSnapshot($snapshot);

        // Konfigurasi invalid tidak boleh dipakai assessment resmi.
        $check = $this->validation->validate($engineConfig);
        if ($check['status'] === 'invalid') {
            throw ValidationException::withMessages([
                'config' => 'Konfigurasi versi '.$version->version.' invalid: '
                    .collect($check['issues'])->where('severity', 'error')->pluck('message')->implode(' | '),
            ]);
        }

        $candidates = $this->eligibleApplications($scheme, $snapshot);

        $assessment = ScholarshipAssessment::create([
            'scheme_id' => $scheme->id,
            'scheme_version_id' => $version->id,
            'version' => ((int) $scheme->assessments()->max('version')) + 1,
            'status' => 'running',
            'configuration_snapshot' => $snapshot,
            'quota' => (int) ($snapshot['scheme']['quota'] ?? $scheme->quota),
            'ranking_policy' => [
                'ranking_policy' => $snapshot['scheme']['ranking_policy'] ?? null,
                'tie_breaker_policy' => $snapshot['scheme']['tie_breaker_policy'] ?? null,
            ],
            'candidate_count' => $candidates->count(),
            'started_at' => now(),
            'created_by' => auth()->id(),
        ]);

        $this->audit->log('assessment.started', $assessment, null, [
            'version' => $assessment->version,
            'scheme_version' => $version->version,
            'candidate_count' => $candidates->count(),
        ]);

        try {
            $pipeline = $this->runPipeline($snapshot, $engineConfig, $candidates);

            DB::transaction(function () use ($assessment, $pipeline, $candidates) {
                $this->persistResults($assessment, $pipeline, $candidates);
            });
        } catch (\Throwable $e) {
            $assessment->update(['status' => 'failed', 'completed_at' => now()]);
            throw $e;
        }

        return $assessment->fresh(['results', 'rankings', 'quotaAllocations']);
    }

    /**
     * Pipeline inferensi + ranking + kuota. Dipakai bersama oleh simulation.
     *
     * @return array{items: Collection, summary: array}
     */
    public function runPipeline(array $snapshot, array $engineConfig, Collection $candidates): array
    {
        $variables = $engineConfig['variables'];
        $membershipFunctions = $engineConfig['membership_functions'];
        $activeRules = array_values(array_filter(
            $engineConfig['rules'],
            fn (array $r) => ($r['is_active'] ?? true) === true,
        ));

        $criteria = $snapshot['criteria'] ?? [];
        $quotas = $snapshot['quotas'] ?? [];
        $totalQuota = (int) ($snapshot['scheme']['quota'] ?? 0);
        $reserveCount = (int) ($snapshot['scheme']['reserve_count'] ?? 0);

        $results = collect();

        foreach ($candidates as $application) {
            $resolution = $this->inputResolver->resolve($application, $variables, $criteria);

            $mahasiswa = $application->mahasiswa;
            $sortValues = [
                'ipk' => $mahasiswa?->ipk !== null ? (float) $mahasiswa->ipk : null,
                'semester' => $mahasiswa?->semester !== null ? (int) $mahasiswa->semester : null,
                'submitted_at' => $application->submitted_at?->timestamp,
                'application_number' => $application->application_number,
            ];

            if ($resolution['errors'] !== []) {
                $results->push([
                    'application_id' => $application->id,
                    'mahasiswa_id' => $application->mahasiswa_id,
                    'score' => null,
                    'status' => 'invalid_input',
                    'detail' => [
                        'input_resolution' => $resolution['detail'],
                        'errors' => $resolution['errors'],
                    ],
                    'sort_values' => $sortValues,
                    'mahasiswa' => $mahasiswa ? [
                        'id' => $mahasiswa->id,
                        'nama' => $mahasiswa->nama,
                        'nim' => $mahasiswa->nim,
                        'fakultas' => $mahasiswa->fakultas,
                        'program_studi' => $mahasiswa->program_studi,
                    ] : null,
                ]);

                continue;
            }

            $inference = $this->inference->infer(
                $variables,
                $membershipFunctions,
                $activeRules,
                $resolution['inputs'],
            );

            $results->push([
                'application_id' => $application->id,
                'mahasiswa_id' => $application->mahasiswa_id,
                'score' => $inference['score'],
                'status' => $inference['status'],
                'detail' => [
                    'input_resolution' => $resolution['detail'],
                    'fuzzification' => $inference['fuzzification'],
                    'rules' => $inference['rules'],
                    'defuzzification' => $inference['defuzzification'],
                    'active_rules' => $inference['active_rules'],
                    'total_rules' => $inference['total_rules'],
                ],
                'sort_values' => $sortValues,
                'mahasiswa' => $mahasiswa ? [
                    'id' => $mahasiswa->id,
                    'nama' => $mahasiswa->nama,
                    'nim' => $mahasiswa->nim,
                    'fakultas' => $mahasiswa->fakultas,
                    'program_studi' => $mahasiswa->program_studi,
                ] : null,
            ]);
        }

        // Ranking
        $policy = [
            'ranking_policy' => $snapshot['scheme']['ranking_policy'] ?? null,
            'tie_breaker_policy' => $snapshot['scheme']['tie_breaker_policy'] ?? null,
        ];

        $ranked = $this->ranking->rank($results, $policy);
        $classified = $this->ranking->classify($ranked, $totalQuota, $reserveCount);
        $allocation = $this->quota->allocate($classified, $quotas, $totalQuota);

        $items = $allocation['ranked'];

        $summary = [
            'candidate_count' => $items->count(),
            'scored' => $items->whereNotNull('score')->count(),
            'no_applicable_rule' => $items->where('status', 'no_applicable_rule')->count(),
            'invalid_input' => $items->where('status', 'invalid_input')->count(),
            'recommended' => $items->where('selection_status', SelectionStatus::Recommended->value)->count(),
            'reserve' => $items->where('selection_status', SelectionStatus::Reserve->value)->count(),
            'quota' => $allocation['summary'],
        ];

        return ['items' => $items, 'allocations' => $allocation['allocations'], 'summary' => $summary];
    }

    /**
     * Kandidat eligible: aplikasi approved (bila verifikasi diwajibkan) atau
     * submitted+ (bila tidak). Rejected/draft tidak ikut.
     */
    private function eligibleApplications(ScholarshipScheme $scheme, array $snapshot): Collection
    {
        $requiresVerification = (bool) ($snapshot['scheme']['requires_verification'] ?? $scheme->requires_verification);

        $statuses = $requiresVerification
            ? [ApplicationStatus::Approved->value]
            : [
                ApplicationStatus::Submitted->value,
                ApplicationStatus::UnderVerification->value,
                ApplicationStatus::Approved->value,
            ];

        return ScholarshipApplication::query()
            ->where('scheme_id', $scheme->id)
            ->whereIn('status', $statuses)
            ->with(['mahasiswa', 'values.criterion'])
            ->orderBy('id')
            ->get();
    }

    private function persistResults(ScholarshipAssessment $assessment, array $pipeline, Collection $candidates): void
    {
        $items = $pipeline['items'];
        $validIds = $items->pluck('application_id')->all();

        // Kandidat eligible yang tidak masuk pipeline (mis. tidak resolve)
        // tetap dicatat agar tidak ada yang hilang.
        foreach ($candidates as $application) {
            if (in_array($application->id, $validIds, true)) {
                continue;
            }

            $assessment->results()->create([
                'application_id' => $application->id,
                'mahasiswa_id' => $application->mahasiswa_id,
                'score' => null,
                'rank' => null,
                'status' => 'not_evaluated',
                'detail' => ['reason' => 'Tidak masuk pipeline penilaian.'],
            ]);
        }

        foreach ($items as $item) {
            $assessment->results()->create([
                'application_id' => $item['application_id'],
                'mahasiswa_id' => $item['mahasiswa_id'],
                'score' => $item['score'],
                'rank' => $item['rank'],
                'status' => $item['status'],
                'detail' => $item['detail'],
            ]);

            // Hanya kandidat dengan rank valid yang masuk tabel ranking.
            // Kandidat no_applicable_rule / invalid_input tetap tercatat di
            // scholarship_assessment_results (tanpa peringkat) — tidak boleh
            // muncul di ranking resmi dengan rank semu (mis. 0).
            if ($item['rank'] !== null) {
                $assessment->rankings()->create([
                    'application_id' => $item['application_id'],
                    'rank' => $item['rank'],
                    'score' => $item['score'],
                    'status' => $item['selection_status'] ?? SelectionStatus::NotRecommended->value,
                    'is_tie' => $item['is_tie'] ?? false,
                ]);
            }

            if (($item['allocated'] ?? false) === true) {
                $scopeDetail = $pipeline['allocations']
                    ->firstWhere('application_id', $item['application_id']);

                $assessment->quotaAllocations()->create([
                    'application_id' => $item['application_id'],
                    'scholarship_quota_id' => null,
                    'scope_detail' => $scopeDetail['scopes'] ?? null,
                    'status' => SelectionStatus::Recommended->value,
                    'allocated_at' => now(),
                ]);
            }
        }

        $assessment->update([
            'status' => 'completed',
            'candidate_count' => count($validIds) ?: $candidates->count(),
            'summary' => $pipeline['summary'],
            'completed_at' => now(),
        ]);

        $this->audit->log('assessment.completed', $assessment, null, [
            'version' => $assessment->version,
            'summary' => $pipeline['summary'],
        ]);
    }
}
