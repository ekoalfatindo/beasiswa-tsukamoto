<?php

declare(strict_types=1);

namespace App\Services\ScholarshipDss;

use App\Enums\SelectionStatus;
use Illuminate\Support\Collection;

/**
 * Ranking Engine — terpisah dari Fuzzy Engine.
 *
 * Mengurutkan hasil penilaian berdasarkan kebijakan yang configurable:
 *   ranking_policy:    field utama (default 'score', desc)
 *   tie_breaker_policy: daftar aturan tie-breaker berurutan.
 *
 * Setiap aturan: {field, direction} — field yang didukung:
 *   score, ipk, semester, submitted_at, application_number, rank_score_custom
 * Untuk field non-bawaan, caller menyediakan 'sort_values' per application_id.
 */
final class RankingService
{
    /**
     * @param  Collection<int, array{application_id:int, mahasiswa_id:int, score:float|null,
     *          status:string, detail?:array, sort_values?:array<string,mixed>}>  $results
     * @param  array{ranking_policy?: array, tie_breaker_policy?: array}  $policy
     * @return Collection<int, array> results + rank + is_tie
     */
    public function rank(Collection $results, array $policy = []): Collection
    {
        $items = $results->values()->map(function (array $r) {
            $r['sort_values'] = $r['sort_values'] ?? [];

            return $r;
        });

        $primary = $policy['ranking_policy'] ?? ['field' => 'score', 'direction' => 'desc'];
        $tieBreakers = $policy['tie_breaker_policy'] ?? [];

        $scored = $items->filter(fn (array $r) => $r['score'] !== null && $r['status'] !== 'no_applicable_rule');
        $unscored = $items->filter(fn (array $r) => $r['score'] === null || $r['status'] === 'no_applicable_rule');

        $sorted = $scored->sort(function (array $a, array $b) use ($primary, $tieBreakers) {
            return $this->compare($a, $b, array_merge([$primary], $tieBreakers));
        })->values();

        $ranked = collect();
        $previous = null;
        $currentRank = 0;

        foreach ($sorted as $index => $item) {
            $isTie = $previous !== null && $this->isEqualOnPrimary($previous, $item, $primary, $tieBreakers);

            if (! $isTie) {
                $currentRank = $index + 1;
            }

            $item['rank'] = $currentRank;
            $item['is_tie'] = $isTie;
            $ranked->push($item);
            $previous = $item;
        }

        // Kandidat tanpa skor valid tetap tercatat dengan rank null.
        foreach ($unscored as $item) {
            $item['rank'] = null;
            $item['is_tie'] = false;
            $ranked->push($item);
        }

        return $ranked->sortBy(fn (array $r) => $r['rank'] ?? PHP_INT_MAX)->values();
    }

    /**
     * Tentukan status seleksi rekomendatif berdasarkan ranking + kuota.
     *
     * @param  Collection  $ranked  hasil RankingService::rank()
     * @param  int  $quota  kuota utama
     * @param  int  $reserve  jumlah cadangan
     */
    public function classify(Collection $ranked, int $quota, int $reserve = 0): Collection
    {
        return $ranked->map(function (array $item) use ($quota, $reserve) {
            if ($item['rank'] === null) {
                $item['selection_status'] = SelectionStatus::NoApplicableRule->value;

                return $item;
            }

            if ($item['rank'] <= $quota) {
                $item['selection_status'] = SelectionStatus::Recommended->value;
            } elseif ($item['rank'] <= $quota + $reserve) {
                $item['selection_status'] = SelectionStatus::Reserve->value;
            } else {
                $item['selection_status'] = SelectionStatus::NotRecommended->value;
            }

            return $item;
        });
    }

    private function compare(array $a, array $b, array $rules): int
    {
        foreach ($rules as $rule) {
            $field = $rule['field'] ?? 'score';
            $direction = strtolower($rule['direction'] ?? 'desc') === 'asc' ? 1 : -1;

            $va = $this->valueOf($a, $field);
            $vb = $this->valueOf($b, $field);

            // Null selalu di akhir.
            if ($va === null && $vb === null) {
                continue;
            }
            if ($va === null) {
                return 1;
            }
            if ($vb === null) {
                return -1;
            }

            $cmp = $va <=> $vb;
            if ($cmp !== 0) {
                return $cmp * $direction;
            }
        }

        // Tie-breaker akhir yang stabil: application_id agar deterministik.
        return ($a['application_id'] ?? 0) <=> ($b['application_id'] ?? 0);
    }

    /**
     * Dua item dianggap seri (is_tie) bila semua aturan menghasilkan nilai
     * yang setara — termasuk tie-breaker. Jika tie-breaker membedakan,
     * maka tidak seri.
     */
    private function isEqualOnPrimary(array $a, array $b, array $primary, array $tieBreakers): bool
    {
        foreach (array_merge([$primary], $tieBreakers) as $rule) {
            $field = $rule['field'] ?? 'score';
            $va = $this->valueOf($a, $field);
            $vb = $this->valueOf($b, $field);

            if ($va === null || $vb === null) {
                if ($va !== $vb) {
                    return false;
                }

                continue;
            }

            if (abs((float) $va - (float) $vb) > 0.000001) {
                return false;
            }
        }

        return true;
    }

    private function valueOf(array $item, string $field): mixed
    {
        if ($field === 'score') {
            return $item['score'];
        }

        return $item['sort_values'][$field] ?? null;
    }
}
