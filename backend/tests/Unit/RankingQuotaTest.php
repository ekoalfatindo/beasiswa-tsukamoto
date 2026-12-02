<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\SelectionStatus;
use App\Services\ScholarshipDss\QuotaAllocationService;
use App\Services\ScholarshipDss\RankingService;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

/**
 * Verifikasi independen Ranking & Quota Allocation — diuji langsung pada
 * service dengan data fabrikasi, tanpa melalui fuzzy engine.
 */
class RankingQuotaTest extends TestCase
{
    private RankingService $ranking;

    private QuotaAllocationService $quota;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ranking = new RankingService;
        $this->quota = new QuotaAllocationService;
    }

    /** @param array<int, float|null> $scores */
    private function items(array $scores, array $extra = []): Collection
    {
        return collect($scores)->map(fn ($score, $i) => array_merge([
            'application_id' => $i + 1,
            'mahasiswa_id' => $i + 1,
            'score' => $score,
            'status' => $score === null ? 'no_applicable_rule' : 'ok',
            'sort_values' => ['ipk' => 3.0 - $i * 0.1, 'semester' => 5, 'submitted_at' => 1000 + $i, 'application_number' => 'APP-'.($i + 1)],
            'mahasiswa' => ['id' => $i + 1, 'nama' => "M{$i}", 'nim' => "N{$i}", 'fakultas' => 'FT', 'program_studi' => 'TI'],
        ], $extra[$i] ?? []))->values();
    }

    public function test_ranking_descending_and_nulls_last(): void
    {
        $results = $this->items([80.0, null, 95.0, 60.0]);
        $ranked = $this->ranking->rank($results);

        $byApp = $ranked->keyBy('application_id');
        $this->assertSame(1, $byApp[3]['rank']);   // 95
        $this->assertSame(2, $byApp[1]['rank']);   // 80
        $this->assertSame(3, $byApp[4]['rank']);   // 60
        $this->assertNull($byApp[2]['rank']);      // null score → tanpa rank
    }

    public function test_tie_gets_same_rank_and_next_skips(): void
    {
        $results = $this->items([90.0, 90.0, 80.0]);
        // Samakan semua field tie-breaker agar benar-benar seri.
        $results = $results->map(fn ($r) => tap($r, function (&$r) {
            $r['sort_values'] = ['ipk' => 3.0, 'semester' => 5, 'submitted_at' => 1000, 'application_number' => 'SAME'];
        }));

        $ranked = $this->ranking->rank($results, [
            'ranking_policy' => ['field' => 'score', 'direction' => 'desc'],
            'tie_breaker_policy' => [],
        ]);

        $byApp = $ranked->keyBy('application_id');
        $this->assertSame(1, $byApp[1]['rank']);
        $this->assertSame(1, $byApp[2]['rank']);
        $this->assertTrue($byApp[2]['is_tie']);
        $this->assertSame(3, $byApp[3]['rank']); // competition ranking: loncat ke 3
    }

    public function test_tie_breaker_ipk_desc(): void
    {
        $results = collect([
            ['application_id' => 1, 'mahasiswa_id' => 1, 'score' => 80.0, 'status' => 'ok',
                'sort_values' => ['ipk' => 3.0, 'semester' => 5, 'submitted_at' => 1, 'application_number' => 'A']],
            ['application_id' => 2, 'mahasiswa_id' => 2, 'score' => 80.0, 'status' => 'ok',
                'sort_values' => ['ipk' => 3.8, 'semester' => 5, 'submitted_at' => 1, 'application_number' => 'B']],
        ]);

        $ranked = $this->ranking->rank($results, [
            'ranking_policy' => ['field' => 'score', 'direction' => 'desc'],
            'tie_breaker_policy' => [['field' => 'ipk', 'direction' => 'desc']],
        ]);

        $byApp = $ranked->keyBy('application_id');
        $this->assertSame(1, $byApp[2]['rank']); // ipk lebih tinggi → rank 1
        $this->assertSame(2, $byApp[1]['rank']);
        $this->assertFalse($byApp[2]['is_tie']);
    }

    public function test_classify_quota_and_reserve(): void
    {
        $results = $this->items([90.0, 80.0, 70.0, 60.0]);
        $ranked = $this->ranking->classify($this->ranking->rank($results), 2, 1);

        $statuses = $ranked->sortBy('rank')->pluck('selection_status', 'rank')->all();
        $this->assertSame(SelectionStatus::Recommended->value, $statuses[1]);
        $this->assertSame(SelectionStatus::Recommended->value, $statuses[2]);
        $this->assertSame(SelectionStatus::Reserve->value, $statuses[3]);
        $this->assertSame(SelectionStatus::NotRecommended->value, $statuses[4]);
    }

    public function test_quota_total_allocation(): void
    {
        $results = $this->items([90.0, 80.0, 70.0]);
        $classified = $this->ranking->classify($this->ranking->rank($results), 2, 1);
        $out = $this->quota->allocate($classified, [], 2);

        $ranked = $out['ranked']->keyBy('application_id');
        $this->assertTrue($ranked[1]['allocated']);
        $this->assertTrue($ranked[2]['allocated']);
        $this->assertSame(2, $out['summary']['total_allocated']);
        $this->assertSame(0, $out['summary']['remaining']);
    }

    public function test_scoped_quota_demotes_and_backfills_reserve(): void
    {
        // 3 kandidat satu fakultas; kuota total 2, kuota fakultas FT = 1.
        // Peringkat: app1, app2 recommended; app3 reserve.
        // app1 (FT) mengisi slot fakultas; app2 (FT) didemosi → slot total
        // tersisa → app3 (FT) juga tidak muat scope → tetap reserve.
        // Lalu skenario backfill: app2 prodi berbeda agar muat scope baru.
        $results = collect([
            ['application_id' => 1, 'mahasiswa_id' => 1, 'score' => 90.0, 'status' => 'ok',
                'sort_values' => ['ipk' => 3.9], 'mahasiswa' => ['fakultas' => 'FT', 'program_studi' => 'TI']],
            ['application_id' => 2, 'mahasiswa_id' => 2, 'score' => 80.0, 'status' => 'ok',
                'sort_values' => ['ipk' => 3.5], 'mahasiswa' => ['fakultas' => 'FT', 'program_studi' => 'SI']],
            ['application_id' => 3, 'mahasiswa_id' => 3, 'score' => 70.0, 'status' => 'ok',
                'sort_values' => ['ipk' => 3.0], 'mahasiswa' => ['fakultas' => 'FT', 'program_studi' => 'TI']],
        ]);

        $quotas = [
            ['scope' => 'fakultas', 'scope_value' => 'FT', 'quota' => 1],
        ];

        $classified = $this->ranking->classify($this->ranking->rank($results), 2, 1);
        $out = $this->quota->allocate($classified, $quotas, 2);
        $ranked = $out['ranked']->keyBy('application_id');

        // app1 FT → alokasi. app2 FT → scope FT penuh → demoted reserve.
        // app3 FT (reserve) → scope FT tetap penuh → tidak dipromosikan.
        $this->assertTrue($ranked[1]['allocated']);
        $this->assertSame(SelectionStatus::Reserve->value, $ranked[2]['selection_status']);
        $this->assertSame(SelectionStatus::Reserve->value, $ranked[3]['selection_status']);
        $this->assertSame(1, $out['summary']['total_allocated']);
    }

    public function test_reserve_promoted_when_scope_frees_slot(): void
    {
        // app1 fakultas A (penuh scope A=1), app2 fakultas B, app3 fakultas B reserve.
        // Kuota total 2. app1+app2 recommended by rank; scope A=1, scope B=1.
        // app2 (B) muat; app3 (B, reserve) → scope B penuh → tidak promote.
        // Ubah: hanya ada scope A → app3 B tak kena scope → promote via pass 2
        // karena app2 demoted? Tidak — app2 B tanpa scope applicable → fits total.
        // Skenario backfill murni: app1 scope penuh memblokir app2 (demoted),
        // app3 tanpa scope constraint → dipromosikan pass 2.
        $results = collect([
            ['application_id' => 1, 'mahasiswa_id' => 1, 'score' => 90.0, 'status' => 'ok',
                'sort_values' => ['ipk' => 3.9], 'mahasiswa' => ['fakultas' => 'FA', 'program_studi' => 'TI']],
            ['application_id' => 2, 'mahasiswa_id' => 2, 'score' => 80.0, 'status' => 'ok',
                'sort_values' => ['ipk' => 3.5], 'mahasiswa' => ['fakultas' => 'FA', 'program_studi' => 'SI']],
            ['application_id' => 3, 'mahasiswa_id' => 3, 'score' => 70.0, 'status' => 'ok',
                'sort_values' => ['ipk' => 3.0], 'mahasiswa' => ['fakultas' => 'FB', 'program_studi' => 'EK']],
        ]);

        // Scope FA=1 → app1 FA mengisi; app2 FA demoted; app3 FB tak ada scope →
        // pass 2 promote karena total quota 2 masih sisa 1 slot.
        $quotas = [['scope' => 'fakultas', 'scope_value' => 'FA', 'quota' => 1]];

        $classified = $this->ranking->classify($this->ranking->rank($results), 2, 1);
        $out = $this->quota->allocate($classified, $quotas, 2);
        $ranked = $out['ranked']->keyBy('application_id');

        $this->assertTrue($ranked[1]['allocated']);
        $this->assertSame(SelectionStatus::Reserve->value, $ranked[2]['selection_status']); // FA demoted
        $this->assertSame(SelectionStatus::Recommended->value, $ranked[3]['selection_status']); // FB promoted
        $this->assertTrue($ranked[3]['allocated']);
        $this->assertSame(2, $out['summary']['total_allocated']);
    }

    public function test_no_double_allocation(): void
    {
        $results = $this->items([90.0, 80.0, 70.0, 60.0]);
        $classified = $this->ranking->classify($this->ranking->rank($results), 3, 1);
        $out = $this->quota->allocate($classified, [], 3);

        $allocated = $out['ranked']->where('allocated', true)->count();
        $this->assertSame(3, $allocated);
        $this->assertSame(3, $out['summary']['total_allocated']);
    }
}
