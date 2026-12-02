<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\ScholarshipDss\FuzzyEngine\FuzzificationService;
use App\Services\ScholarshipDss\FuzzyEngine\MembershipFunctionService;
use App\Services\ScholarshipDss\FuzzyEngine\RuleEvaluationService;
use App\Services\ScholarshipDss\FuzzyEngine\TsukamotoInferenceService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Verifikasi matematis independen terhadap Fuzzy Tsukamoto.
 *
 * ReferenceTsukamoto adalah implementasi matematis sederhana yang ditulis
 * terpisah dari production engine — expected value TIDAK dihitung memakai
 * service produksi, sehingga bug engine tidak ikut terbawa ke expected result.
 */
class ReferenceTsukamotoTest extends TestCase
{
    // ---------- Independent reference implementation ----------

    /** Evaluasi membership function versi referensi (formula textbook). */
    private function refMu(string $type, array $p, float $x): float
    {
        return match ($type) {
            'linear_up' => $x <= $p['a'] ? 0.0 : ($x >= $p['b'] ? 1.0 : ($x - $p['a']) / ($p['b'] - $p['a'])),
            'linear_down' => $x <= $p['a'] ? 1.0 : ($x >= $p['b'] ? 0.0 : ($p['b'] - $x) / ($p['b'] - $p['a'])),
            'triangular' => $this->refTriangular($p, $x),
            'trapezoidal' => $this->refTrapezoidal($p, $x),
            default => throw new \InvalidArgumentException($type),
        };
    }

    private function refTriangular(array $p, float $x): float
    {
        [$a, $b, $c] = [$p['a'], $p['b'], $p['c']];
        if ($x == $b) {
            return 1.0; // puncak selalu 1, termasuk kasus degenerate a=b / b=c
        }
        if ($x <= $a || $x >= $c) {
            return 0.0;
        }
        if ($x < $b) {
            return $b == $a ? 0.0 : ($x - $a) / ($b - $a);
        }

        return $c == $b ? 0.0 : ($c - $x) / ($c - $b);
    }

    private function refTrapezoidal(array $p, float $x): float
    {
        [$a, $b, $c, $d] = [$p['a'], $p['b'], $p['c'], $p['d']];
        if ($x <= $a || $x >= $d) {
            return 0.0;
        }
        if ($x >= $b && $x <= $c) {
            return 1.0;
        }
        if ($x < $b) {
            return $b == $a ? 0.0 : ($x - $a) / ($b - $a);
        }

        return $d == $c ? 0.0 : ($d - $x) / ($d - $c);
    }

    /** Inverse untuk output monoton. */
    private function refInverse(string $type, array $p, float $alpha): float
    {
        return match ($type) {
            'linear_up' => $p['a'] + $alpha * ($p['b'] - $p['a']),
            'linear_down' => $p['b'] - $alpha * ($p['b'] - $p['a']),
            default => throw new \InvalidArgumentException($type),
        };
    }

    /**
     * Hitung skor Tsukamoto secara independen:
     * fuzzifikasi -> alpha (AND=min/OR=max) -> z=inv(alpha) -> Z=Σαz/Σα.
     *
     * @return array{score: float|null, alphas: array<string, float>, zs: array<string, float>}
     */
    private function referenceInfer(array $variables, array $mfs, array $rules, array $inputs): array
    {
        // fuzzifikasi
        $degree = [];
        foreach ($variables as $v) {
            if (($v['role'] ?? 'input') !== 'input') {
                continue;
            }
            $code = $v['code'];
            if (! array_key_exists($code, $inputs)) {
                continue;
            }
            foreach ($mfs as $mf) {
                if ($mf['variable_code'] === $code) {
                    $degree[$code][$mf['code']] = $this->refMu($mf['type'], $mf['parameters'], (float) $inputs[$code]);
                }
            }
        }

        // output MF index
        $outMf = [];
        foreach ($mfs as $mf) {
            $outMf[$mf['variable_code']][$mf['code']] = $mf;
        }

        $num = 0.0;
        $den = 0.0;
        $alphas = [];
        $zs = [];

        foreach ($rules as $rule) {
            if (! ($rule['is_active'] ?? true)) {
                continue;
            }
            $conds = [];
            $missing = false;
            foreach ($rule['conditions'] as $c) {
                $d = $degree[$c['variable_code']][$c['membership_code']] ?? null;
                if ($d === null) {
                    $missing = true;
                }
                $conds[] = $d ?? 0.0;
            }
            $alpha = ($conds === [] || $missing)
                ? 0.0
                : (($rule['operator'] ?? 'AND') === 'OR' ? max($conds) : min($conds));

            $alphas[$rule['code']] = $alpha;

            if ($alpha <= 0.0) {
                $zs[$rule['code']] = null;

                continue;
            }

            $out = $rule['output'];
            $mf = $outMf[$out['variable_code']][$out['membership_code']];
            $z = $this->refInverse($mf['type'], $mf['parameters'], $alpha);
            $zs[$rule['code']] = $z;
            $num += $alpha * $z;
            $den += $alpha;
        }

        return [
            'score' => $den > 0 ? $num / $den : null,
            'alphas' => $alphas,
            'zs' => $zs,
        ];
    }

    private function engine(): TsukamotoInferenceService
    {
        return new TsukamotoInferenceService(
            new FuzzificationService(new MembershipFunctionService),
            new RuleEvaluationService,
            new MembershipFunctionService,
        );
    }

    /**
     * Konfigurasi uji dengan 3 rule aktif (2 AND + 1 OR) dan output
     * linear_up/linear_down — dicampur agar alpha dan z bervariasi.
     */
    private function richConfig(): array
    {
        return [
            'variables' => [
                ['code' => 'ipk', 'role' => 'input', 'domain_min' => 0, 'domain_max' => 4, 'is_active' => true],
                ['code' => 'income', 'role' => 'input', 'domain_min' => 0, 'domain_max' => 10, 'is_active' => true],
                ['code' => 'score', 'role' => 'output', 'domain_min' => 0, 'domain_max' => 100, 'is_active' => true],
            ],
            'membership_functions' => [
                ['variable_code' => 'ipk', 'code' => 'low', 'type' => 'linear_down', 'parameters' => ['a' => 2.0, 'b' => 3.0]],
                ['variable_code' => 'ipk', 'code' => 'high', 'type' => 'linear_up', 'parameters' => ['a' => 2.5, 'b' => 3.5]],
                ['variable_code' => 'income', 'code' => 'low', 'type' => 'triangular', 'parameters' => ['a' => 0.0, 'b' => 2.0, 'c' => 5.0]],
                ['variable_code' => 'income', 'code' => 'high', 'type' => 'linear_up', 'parameters' => ['a' => 4.0, 'b' => 8.0]],
                ['variable_code' => 'score', 'code' => 'bad', 'type' => 'linear_down', 'parameters' => ['a' => 20.0, 'b' => 60.0]],
                ['variable_code' => 'score', 'code' => 'good', 'type' => 'linear_up', 'parameters' => ['a' => 40.0, 'b' => 90.0]],
            ],
            'rules' => [
                [
                    'code' => 'R1', 'operator' => 'AND', 'is_active' => true,
                    'output' => ['variable_code' => 'score', 'membership_code' => 'good'],
                    'conditions' => [
                        ['variable_code' => 'ipk', 'membership_code' => 'high'],
                        ['variable_code' => 'income', 'membership_code' => 'low'],
                    ],
                ],
                [
                    'code' => 'R2', 'operator' => 'AND', 'is_active' => true,
                    'output' => ['variable_code' => 'score', 'membership_code' => 'bad'],
                    'conditions' => [
                        ['variable_code' => 'ipk', 'membership_code' => 'low'],
                        ['variable_code' => 'income', 'membership_code' => 'high'],
                    ],
                ],
                [
                    'code' => 'R3', 'operator' => 'OR', 'is_active' => true,
                    'output' => ['variable_code' => 'score', 'membership_code' => 'good'],
                    'conditions' => [
                        ['variable_code' => 'ipk', 'membership_code' => 'high'],
                        ['variable_code' => 'income', 'membership_code' => 'high'],
                    ],
                ],
                [
                    'code' => 'R4_DEAD', 'operator' => 'AND', 'is_active' => true,
                    'output' => ['variable_code' => 'score', 'membership_code' => 'bad'],
                    'conditions' => [
                        ['variable_code' => 'ipk', 'membership_code' => 'low'],
                        ['variable_code' => 'income', 'membership_code' => 'low'],
                    ],
                ],
            ],
        ];
    }

    #[DataProvider('inferenceCases')]
    public function test_production_matches_independent_reference(array $inputs): void
    {
        $config = $this->richConfig();

        $expected = $this->referenceInfer($config['variables'], $config['membership_functions'], $config['rules'], $inputs);
        $actual = $this->engine()->infer(
            $config['variables'],
            $config['membership_functions'],
            $config['rules'],
            $inputs,
        );

        if ($expected['score'] === null) {
            $this->assertSame('no_applicable_rule', $actual['status']);
            $this->assertNull($actual['score']);

            return;
        }

        $this->assertSame('ok', $actual['status']);
        $this->assertEqualsWithDelta($expected['score'], $actual['score'], 1e-3);

        // Alpha dan z per rule harus cocok dengan referensi.
        foreach ($expected['alphas'] as $code => $alpha) {
            $rule = collect($actual['rules'])->firstWhere('rule_code', $code);
            $this->assertNotNull($rule, "Rule {$code} tidak ditemukan");
            $this->assertEqualsWithDelta($alpha, $rule['alpha'], 1e-5, "Alpha {$code} berbeda");

            $expectedZ = $expected['zs'][$code];
            if ($expectedZ === null) {
                $this->assertNull($rule['z']);
            } else {
                $this->assertEqualsWithDelta($expectedZ, $rule['z'], 1e-4, "z {$code} berbeda");
            }
        }
    }

    public static function inferenceCases(): array
    {
        return [
            'all rules moderate' => [['ipk' => 3.0, 'income' => 4.5]],
            'ipk high income low' => [['ipk' => 3.4, 'income' => 1.0]],
            'ipk low income high' => [['ipk' => 2.2, 'income' => 7.0]],
            'boundary ipk' => [['ipk' => 2.5, 'income' => 2.0]],
            'boundary income' => [['ipk' => 3.1, 'income' => 4.0]],
            'out of domain high' => [['ipk' => 4.0, 'income' => 10.0]],
            'out of domain low' => [['ipk' => 0.0, 'income' => 0.0]],
            'no rule fires' => [['ipk' => 2.1, 'income' => 2.5]],
            'fractional' => [['ipk' => 2.87, 'income' => 3.33]],
        ];
    }

    public function test_manual_weighted_average_case_a(): void
    {
        // Test Case A — dua rule aktif, alpha & z dihitung manual.
        // ipk=3.0 → high: (3.0-2.5)/1 = 0.5 ; income=1.0 → low(tri): (2-1)/2 = 0.5
        // R1 alpha = min(0.5,0.5)=0.5, output good linear_up[40,90] → z=40+0.5*50=65
        // R3 alpha = max(0.5, income_high=0) = 0.5 → z=65
        // R2, R4 alpha=0
        // Z = (0.5*65 + 0.5*65) / (0.5+0.5) = 65
        $config = $this->richConfig();
        $result = $this->engine()->infer(
            $config['variables'], $config['membership_functions'], $config['rules'],
            ['ipk' => 3.0, 'income' => 1.0],
        );

        $this->assertSame('ok', $result['status']);
        $this->assertEqualsWithDelta(65.0, $result['score'], 1e-6);
        $this->assertEqualsWithDelta(1.0, $result['defuzzification']['denominator'], 1e-6);
        $this->assertEqualsWithDelta(65.0, $result['defuzzification']['numerator'], 1e-6);
    }

    public function test_manual_mixed_output_case(): void
    {
        // Test Case B — rule dengan output berbeda (good vs bad).
        // ipk=2.2 → low: (3-2.2)/1=0.8, high:0 ; income=7 → high:(7-4)/4=0.75, low(tri 0,2,5):0
        // R2 alpha=min(0.8,0.75)=0.75 → bad linear_down[20,60]: z=60-0.75*40=30
        // R3 alpha=max(0,0.75)=0.75 → good: z=40+0.75*50=77.5
        // R1 alpha=min(0,0)=0 ; R4 min(0.8,0)=0
        // Z = (0.75*30 + 0.75*77.5)/1.5 = (22.5+58.125)/1.5 = 80.625/1.5 = 53.75
        $config = $this->richConfig();
        $result = $this->engine()->infer(
            $config['variables'], $config['membership_functions'], $config['rules'],
            ['ipk' => 2.2, 'income' => 7.0],
        );

        $this->assertSame('ok', $result['status']);
        $this->assertEqualsWithDelta(53.75, $result['score'], 1e-6);
    }

    public function test_zero_firing_gives_no_applicable_rule(): void
    {
        // Test Case I — semua rule alpha=0 → bukan skor 0.
        $config = $this->richConfig();
        // ipk=2.1: low=(3-2.1)=0.9, high=0 ; income=2.5: low tri=(5-2.5)/3≈0.833, high=0
        // R1 min(0, .833)=0 ; R2 min(.9,0)=0 ; R3 max(0,0)=0 ; R4 min(.9,.833)=0.833!
        // R4 fires → pakai input lain: ipk=2.6 (low 0.4, high 0.1), income=2.5
        // R4: min(low_ipk? ipk low=(3-2.6)=0.4, income low 0.833)=0.4 fires too.
        // Cari input di mana SEMUA nol: butuh ipk high=0 (ipk<=2.5) DAN ipk low=0 (ipk>=3)
        // → mustahil untuk AND... OR rule R3: max(high_ipk, high_income)=0 butuh keduanya 0.
        // ipk<=2.5 (high=0), income<=4 (high=0), income low>0 selalu, ipk low>0 selalu
        // R1: min(high_ipk=0, low_inc)>0)=0 ; R2: min(low_ipk>0, high_inc=0)=0
        // R3: max(0,0)=0 ; R4: min(low_ipk>0, low_inc>0)>0 → fires!
        // R4 selalu fire bila ipk<3 & income<5. Untuk semua nol: ipk>=3 (low=0) & income>=8(high=1,low=0)
        // → R1: min(high_ipk=1? ipk=3.2→high 0.7, low_inc=0)=0 ; R2: min(low_ipk=0, high_inc=1)=0
        // R3: max(0.7,1)=1 fires! income high=1 & ipk high=0.7.
        // ipk<=2.5 → high_ipk=0; income<=4 → high_inc=0; income>5 → low_inc=0; ipk>=3 → low_ipk=0
        // ipk<=2.5 & ipk>=3 mustahil. income<=4 & income>5 mustahil.
        // R4: min(low_ipk, low_inc): butuh salah satu 0 → ipk>=3 atau income>=5.
        // Kombinasi: ipk>=3 (low_ipk=0) & income<=4 (high_inc=0, low_inc>0)
        //   R1: min(high_ipk>0? ipk=3.2→0.7, low_inc>0)=>0 fires. hmm.
        // ipk>=3.5 → high_ipk=1, low_ipk=0. income<=4 → low_inc>0, high_inc=0.
        //   R1: min(1, low_inc>0) fires.
        // income 5-8: low_inc=0 (x>c=5), high_inc>0. ipk<=2.5: low_ipk>0, high_ipk=0.
        //   R1: min(0,0)=0 ; R2: min(low_ipk>0, high_inc>0)>0 fires.
        // income<=2 → low_inc=1, high_inc=0. ipk>=3.5 → high_ipk=1, low_ipk=0.
        //   R1: min(1,1)=1 fires.
        // ipk<=2.5 & income<=2: R1 min(0,1)=0; R2 min(low_ipk>0,0)=0; R3 max(0,0)=0;
        //   R4 min(low_ipk>0, low_inc=1)>0 fires (ipk=2.2→low 0.8, income=1→low 1) =0.8.
        // R4 fires karena low_ipk & low_inc keduanya >0. Untuk R4=0: ipk>=3 ATAU income>=5.
        // ipk>=3 & income>=5: R1 min(high_ipk>0, low_inc=0)=0 ; R2 min(low_ipk=0? ipk>=3→low=(3-ipk)<=0→0, high_inc>0)=0
        //   R3: max(high_ipk>0, high_inc>0)>0 fires (ipk=3.2→0.7, income=6→0.5) → fires!
        // ipk>=3.5 (high=1) & income>=8 (high=1): R3 max(1,1)=1 fires.
        // ipk<=2.5 & income>=8: R2 min(low_ipk>0, high_inc=1)>0 fires.
        // income>=5 (low_inc=0) & ipk<=2.5 (high_ipk=0): R3 max(0, high_inc>0)=high_inc>0 fires.
        // income>=5 & ipk>=3: covered → R3 fires via highs.
        // Jadi untuk SEMUA nol perlu: high_ipk=0 (ipk<=2.5), high_inc=0 (income<=4),
        //   low_ipk=0 (ipk>=3) → mustahil; atau low_inc=0 (income>=5) & high_inc=0 (income<=4) mustahil.
        // R4: min(low_ipk, low_inc)=0 butuh ipk>=3 atau income>=5 — keduanya bikin rule lain fire.
        // Kesimpulan: dengan config ini mustahil semua nol → gunakan config khusus.
        $config = $this->richConfig();
        $config['rules'] = [[
            'code' => 'ONLY', 'operator' => 'AND', 'is_active' => true,
            'output' => ['variable_code' => 'score', 'membership_code' => 'good'],
            'conditions' => [
                ['variable_code' => 'ipk', 'membership_code' => 'high'],
                ['variable_code' => 'income', 'membership_code' => 'high'],
            ],
        ]];
        // ipk=2.0 → high=0 ; income=1.0 → high=0 → alpha=0
        $result = $this->engine()->infer(
            $config['variables'], $config['membership_functions'], $config['rules'],
            ['ipk' => 2.0, 'income' => 1.0],
        );

        $this->assertSame('no_applicable_rule', $result['status']);
        $this->assertNull($result['score']);
        $this->assertEqualsWithDelta(0.0, $result['defuzzification']['denominator'], 1e-9);
    }

    public function test_inactive_rule_not_evaluated(): void
    {
        $config = $this->richConfig();
        $config['rules'][0]['is_active'] = false; // R1 off

        $expected = $this->referenceInfer($config['variables'], $config['membership_functions'], $config['rules'], ['ipk' => 3.0, 'income' => 1.0]);
        $actual = $this->engine()->infer(
            $config['variables'], $config['membership_functions'], $config['rules'],
            ['ipk' => 3.0, 'income' => 1.0],
        );

        $this->assertEqualsWithDelta($expected['score'] ?? -1, $actual['score'] ?? -1, 1e-3);
    }

    public function test_membership_invariants_include_degenerate_params(): void
    {
        $service = new MembershipFunctionService;
        $cases = [
            ['triangular', ['a' => 0, 'b' => 5, 'c' => 5]],   // b=c degenerate
            ['triangular', ['a' => 2, 'b' => 2, 'c' => 6]],   // a=b degenerate
            ['trapezoidal', ['a' => 0, 'b' => 0, 'c' => 3, 'd' => 5]], // a=b
            ['trapezoidal', ['a' => 0, 'b' => 3, 'c' => 5, 'd' => 5]], // c=d
            ['trapezoidal', ['a' => 0, 'b' => 3, 'c' => 3, 'd' => 5]], // b=c point plateau
        ];

        foreach ($cases as [$type, $params]) {
            for ($x = -2; $x <= 8; $x += 0.13) {
                $v = $service->evaluate($type, $params, $x);
                $this->assertGreaterThanOrEqual(0.0, $v, "{$type} di bawah 0 pada x={$x}");
                $this->assertLessThanOrEqual(1.0, $v, "{$type} di atas 1 pada x={$x}");
                $this->assertFalse(is_nan($v) || is_infinite($v), "{$type} menghasilkan non-finite pada x={$x}");
            }
        }
    }

    public function test_degenerate_triangular_peak_is_one(): void
    {
        $service = new MembershipFunctionService;
        // Puncak fuzzy set harus selalu bernilai 1 — termasuk parameter degenerate.
        $this->assertSame(1.0, $service->evaluate('triangular', ['a' => 0, 'b' => 5, 'c' => 5], 5.0));
        $this->assertSame(1.0, $service->evaluate('triangular', ['a' => 2, 'b' => 2, 'c' => 6], 2.0));
        // Tepat di luar puncel tetap 0.
        $this->assertSame(0.0, $service->evaluate('triangular', ['a' => 0, 'b' => 5, 'c' => 5], 5.5));
        $this->assertSame(0.0, $service->evaluate('triangular', ['a' => 2, 'b' => 2, 'c' => 6], 1.5));
    }

    public function test_reproducibility_same_input_same_output(): void
    {
        // Test Case L — input & konfigurasi sama → hasil identik.
        $config = $this->richConfig();
        $inputs = ['ipk' => 3.17, 'income' => 4.42];

        $r1 = $this->engine()->infer($config['variables'], $config['membership_functions'], $config['rules'], $inputs);
        $r2 = $this->engine()->infer($config['variables'], $config['membership_functions'], $config['rules'], $inputs);

        $this->assertSame($r1['score'], $r2['score']);
        $this->assertSame($r1['defuzzification'], $r2['defuzzification']);
    }
}
