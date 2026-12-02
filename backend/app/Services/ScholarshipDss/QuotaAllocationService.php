<?php

declare(strict_types=1);

namespace App\Services\ScholarshipDss;

use App\Enums\SelectionStatus;
use Illuminate\Support\Collection;

/**
 * Quota Allocation Engine.
 *
 * Mengalokasikan kandidat 'recommended' ke kuota:
 * - scope 'total'      : kuota keseluruhan skema
 * - scope 'fakultas'   : scope_value = nama fakultas mahasiswa
 * - scope 'prodi'      : scope_value = program studi
 *
 * Seorang kandidat mengonsumsi satu slot pada kuota total DAN pada setiap
 * kuota scope yang berlaku baginya. Kandidat yang tidak muat pada salah
 * satu scope diturunkan ke 'reserve'. Tidak ada alokasi ganda.
 */
final class QuotaAllocationService
{
    /**
     * @param  Collection<int, array>  $ranked  hasil RankingService::classify()
     *                                          setiap item: application_id, mahasiswa (array), selection_status,
     *                                          rank, score.
     * @param  array<int, array{scope:string, scope_value:?string, quota:int}>  $quotas
     * @return array{allocations: Collection, ranked: Collection, summary: array}
     */
    public function allocate(Collection $ranked, array $quotas, int $totalQuota): array
    {
        $used = 0;
        $scopedUsed = []; // "scope|value" => count
        $allocatedIds = [];
        $allocations = collect();
        $items = $ranked->keyBy('application_id');

        // Status awal sebelum alokasi — pass kedua hanya mempromosikan
        // kandidat yang memang berstatus 'reserve' menurut peringkat.
        $originalStatus = $items->map(fn (array $i) => $i['selection_status'] ?? null);

        $ordered = $ranked->sortBy(fn (array $r) => $r['rank'] ?? PHP_INT_MAX)->values();

        // Pass 1: kandidat 'recommended' sesuai peringkat.
        foreach ($ordered as $item) {
            if (($item['selection_status'] ?? null) !== SelectionStatus::Recommended->value) {
                continue;
            }

            $applicable = $this->applicableScopes($quotas, $item['mahasiswa'] ?? []);

            if (! $this->fits($applicable, $used, $scopedUsed, $totalQuota)) {
                // Turunkan ke cadangan; kandidat lain masih bisa mengisi scope.
                $demoted = $items->get($item['application_id']);
                $demoted['selection_status'] = SelectionStatus::Reserve->value;
                $demoted['allocation_note'] = 'Kuota tidak mencukupi untuk scope kandidat ini.';
                $items->put($item['application_id'], $demoted);

                continue;
            }

            $this->consume($item, $applicable, $used, $scopedUsed, $allocatedIds, $allocations, $items);
        }

        // Pass 2: promosikan kandidat 'reserve' selama masih ada slot total
        // dan scope tersisa (mis. setelah recommended didemosi).
        foreach ($ordered as $item) {
            $appId = $item['application_id'];
            if ($originalStatus->get($appId) !== SelectionStatus::Reserve->value) {
                continue;
            }

            $current = $items->get($appId);
            if (($current['selection_status'] ?? null) !== SelectionStatus::Reserve->value) {
                continue;
            }

            $applicable = $this->applicableScopes($quotas, $current['mahasiswa'] ?? []);

            if (! $this->fits($applicable, $used, $scopedUsed, $totalQuota)) {
                continue;
            }

            $promoted = $items->get($appId);
            $promoted['selection_status'] = SelectionStatus::Recommended->value;
            $items->put($appId, $promoted);

            $this->consume($promoted, $applicable, $used, $scopedUsed, $allocatedIds, $allocations, $items);
        }

        $summary = [
            'total_quota' => $totalQuota,
            'total_allocated' => count($allocatedIds),
            'remaining' => max(0, $totalQuota - count($allocatedIds)),
            'scope_usage' => collect($scopedUsed)
                ->map(fn ($v, $k) => ['scope' => $k, 'used' => $v])
                ->values(),
        ];

        return [
            'allocations' => $allocations,
            'ranked' => $items->values(),
            'summary' => $summary,
        ];
    }

    /**
     * Cek apakah kandidat masih muat: kuota total + seluruh scope yang berlaku.
     *
     * @param  array<int, array{scope:string, scope_value:?string, quota:int}>  $applicable
     * @param  array<string, int>  $scopedUsed
     */
    private function fits(array $applicable, int $used, array $scopedUsed, int $totalQuota): bool
    {
        if ($used >= $totalQuota) {
            return false;
        }

        foreach ($applicable as $scope) {
            $key = $scope['scope'].'|'.($scope['scope_value'] ?? '');
            if (($scopedUsed[$key] ?? 0) >= $scope['quota']) {
                return false;
            }
        }

        return true;
    }

    /**
     * Tandai alokasi beserta konsumsi kuota pada semua scope terkait.
     */
    private function consume(
        array $item,
        array $applicable,
        int &$used,
        array &$scopedUsed,
        array &$allocatedIds,
        $allocations,
        $items,
    ): void {
        $used++;
        foreach ($applicable as $scope) {
            $key = $scope['scope'].'|'.($scope['scope_value'] ?? '');
            $scopedUsed[$key] = ($scopedUsed[$key] ?? 0) + 1;
        }

        $allocatedIds[] = $item['application_id'];
        $allocated = $items->get($item['application_id']);
        $allocated['allocated'] = true;
        $items->put($item['application_id'], $allocated);

        $allocations->push([
            'application_id' => $item['application_id'],
            'status' => SelectionStatus::Recommended->value,
            'scopes' => $applicable,
        ]);
    }

    /**
     * Scope kuota yang berlaku untuk seorang mahasiswa.
     *
     * @return array<int, array{scope:string, scope_value:?string, quota:int}>
     */
    private function applicableScopes(array $quotas, array $mahasiswa): array
    {
        $result = [];

        foreach ($quotas as $quota) {
            $scope = $quota['scope'] ?? 'total';
            if ($scope === 'total') {
                continue; // kuota total ditangani terpisah
            }

            $scopeValue = $quota['scope_value'] ?? null;
            $studentValue = match ($scope) {
                'fakultas' => $mahasiswa['fakultas'] ?? null,
                'prodi', 'program_studi' => $mahasiswa['program_studi'] ?? null,
                default => null,
            };

            if ($studentValue !== null && $scopeValue !== null
                && strcasecmp((string) $studentValue, (string) $scopeValue) === 0) {
                $result[] = $quota;
            }
        }

        return $result;
    }
}
