<?php

declare(strict_types=1);

namespace App\Services\ScholarshipDss;

use App\Enums\ApplicationStatus;
use App\Models\FuzzySimulation;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipScheme;
use App\Services\ScholarshipDss\FuzzyEngine\RuleValidationService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Simulation Engine — MODE A.
 *
 * Menjalankan pipeline penilaian yang sama dengan official assessment,
 * tetapi memakai snapshot konfigurasi live (atau override parameter)
 * dan menyimpan hasil ke fuzzy_simulations — tidak pernah menyentuh
 * hasil seleksi resmi.
 */
final class SimulationService
{
    public function __construct(
        private readonly ConfigurationResolver $resolver,
        private readonly AssessmentService $assessment,
        private readonly RuleValidationService $validation,
        private readonly AuditTrailService $audit,
    ) {}

    /**
     * @param  array{quota?: int, reserve_count?: int, parameters?: array}  $options
     *                                                                                parameters dapat meng-override field snapshot (mis. quota,
     *                                                                                membership parameters, rule is_active) untuk what-if analysis.
     */
    public function run(ScholarshipScheme $scheme, array $options = []): FuzzySimulation
    {
        $snapshot = $this->resolver->snapshotFromScheme($scheme);
        $snapshot = $this->applyOverrides($snapshot, $options['parameters'] ?? []);

        if (isset($options['quota'])) {
            $snapshot['scheme']['quota'] = (int) $options['quota'];
        }
        if (isset($options['reserve_count'])) {
            $snapshot['scheme']['reserve_count'] = (int) $options['reserve_count'];
        }

        $engineConfig = $this->resolver->engineConfigFromSnapshot($snapshot);
        $check = $this->validation->validate($engineConfig);
        if ($check['status'] === 'invalid') {
            throw ValidationException::withMessages([
                'config' => 'Konfigurasi tidak valid untuk simulasi: '
                    .collect($check['issues'])->where('severity', 'error')->pluck('message')->implode(' | '),
            ]);
        }

        $candidates = $this->candidatePool($scheme, $snapshot);

        $simulation = FuzzySimulation::create([
            'scheme_id' => $scheme->id,
            'scheme_version_id' => $scheme->versions()->where('status', 'locked')->orderByDesc('id')->value('id')
                ?? $scheme->versions()->where('status', 'approved')->orderByDesc('id')->value('id'),
            'name' => $options['name'] ?? ('Simulasi '.now()->format('Y-m-d H:i')),
            'parameters' => $options['parameters'] ?? null,
            'configuration_snapshot' => $snapshot,
            'quota' => (int) ($snapshot['scheme']['quota'] ?? 0),
            'candidate_count' => $candidates->count(),
            'created_by' => auth()->id(),
        ]);

        $pipeline = $this->assessment->runPipeline($snapshot, $engineConfig, $candidates);

        DB::transaction(function () use ($simulation, $pipeline) {
            foreach ($pipeline['items'] as $item) {
                $simulation->results()->create([
                    'application_id' => $item['application_id'],
                    'mahasiswa_id' => $item['mahasiswa_id'],
                    'score' => $item['score'],
                    'rank' => $item['rank'],
                    'status' => $item['selection_status'] ?? $item['status'],
                    'detail' => $item['detail'],
                ]);
            }

            $simulation->update([
                'summary' => $pipeline['summary'],
                'candidate_count' => $pipeline['items']->count(),
            ]);
        });

        $this->audit->log('simulation.run', $simulation, null, [
            'candidate_count' => $pipeline['items']->count(),
            'summary' => $pipeline['summary'],
        ]);

        return $simulation->fresh('results');
    }

    /**
     * Bandingkan dua simulasi (atau simulasi vs assessment) per kandidat.
     */
    public function compare(FuzzySimulation $a, FuzzySimulation $b): array
    {
        $resultsA = $a->results->keyBy('application_id');
        $resultsB = $b->results->keyBy('application_id');

        $rows = collect();
        foreach ($resultsA->keys()->merge($resultsB->keys())->unique() as $appId) {
            $ra = $resultsA->get($appId);
            $rb = $resultsB->get($appId);

            $rows->push([
                'application_id' => $appId,
                'score_a' => $ra?->score,
                'rank_a' => $ra?->rank,
                'status_a' => $ra?->status,
                'score_b' => $rb?->score,
                'rank_b' => $rb?->rank,
                'status_b' => $rb?->status,
                'rank_change' => ($ra?->rank !== null && $rb?->rank !== null)
                    ? $ra->rank - $rb->rank : null,
                'score_change' => ($ra?->score !== null && $rb?->score !== null)
                    ? round($rb->score - $ra->score, 4) : null,
            ]);
        }

        return [
            'simulation_a' => ['id' => $a->id, 'name' => $a->name],
            'simulation_b' => ['id' => $b->id, 'name' => $b->name],
            'rows' => $rows->sortBy('application_id')->values(),
        ];
    }

    /**
     * Terapkan override parameter ke snapshot (mis. ubah satu parameter MF).
     * Format: ['membership_functions' => [['variable_code','code','type','parameters']], ...]
     *          ['rules' => [['code','is_active',...]]]
     */
    private function applyOverrides(array $snapshot, array $parameters): array
    {
        foreach ($parameters['membership_functions'] ?? [] as $override) {
            foreach ($snapshot['variables'] as &$var) {
                foreach ($var['membership_functions'] as &$mf) {
                    if ($mf['code'] === ($override['code'] ?? null)
                        && $var['code'] === ($override['variable_code'] ?? $var['code'])) {
                        if (isset($override['parameters'])) {
                            $mf['parameters'] = $override['parameters'];
                        }
                        if (isset($override['type'])) {
                            $mf['type'] = $override['type'];
                        }
                    }
                }
            }
        }

        foreach ($parameters['rules'] ?? [] as $override) {
            foreach ($snapshot['rules'] as &$rule) {
                if ($rule['code'] === ($override['code'] ?? null)) {
                    foreach (['is_active', 'operator', 'priority'] as $key) {
                        if (array_key_exists($key, $override)) {
                            $rule[$key] = $override[$key];
                        }
                    }
                }
            }
        }

        return $snapshot;
    }

    private function candidatePool(ScholarshipScheme $scheme, array $snapshot): Collection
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
}
