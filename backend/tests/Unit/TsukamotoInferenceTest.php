<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\ScholarshipDss\FuzzyEngine\FuzzificationService;
use App\Services\ScholarshipDss\FuzzyEngine\MembershipFunctionService;
use App\Services\ScholarshipDss\FuzzyEngine\RuleEvaluationService;
use App\Services\ScholarshipDss\FuzzyEngine\TsukamotoInferenceService;
use PHPUnit\Framework\TestCase;

/**
 * Verifikasi numerik Fuzzy Tsukamoto dengan contoh yang dihitung manual.
 */
class TsukamotoInferenceTest extends TestCase
{
    private function config(): array
    {
        return [
            'variables' => [
                ['code' => 'ipk', 'name' => 'IPK', 'role' => 'input', 'domain_min' => 0, 'domain_max' => 4, 'is_active' => true],
                ['code' => 'penghasilan', 'name' => 'Penghasilan', 'role' => 'input', 'domain_min' => 0, 'domain_max' => 20000, 'is_active' => true],
                ['code' => 'prioritas', 'name' => 'Prioritas', 'role' => 'output', 'domain_min' => 0, 'domain_max' => 100, 'is_active' => true],
            ],
            'membership_functions' => [
                // IPK
                ['variable_code' => 'ipk', 'code' => 'rendah', 'label' => 'Rendah', 'type' => 'linear_down', 'parameters' => ['a' => 2.0, 'b' => 2.5]],
                ['variable_code' => 'ipk', 'code' => 'tinggi', 'label' => 'Tinggi', 'type' => 'linear_up', 'parameters' => ['a' => 2.5, 'b' => 3.5]],
                // Penghasilan (dalam juta)
                ['variable_code' => 'penghasilan', 'code' => 'rendah', 'label' => 'Rendah', 'type' => 'linear_down', 'parameters' => ['a' => 3.0, 'b' => 5.0]],
                ['variable_code' => 'penghasilan', 'code' => 'tinggi', 'label' => 'Tinggi', 'type' => 'linear_up', 'parameters' => ['a' => 4.0, 'b' => 6.0]],
                // Output prioritas (monoton)
                ['variable_code' => 'prioritas', 'code' => 'rendah', 'label' => 'Rendah', 'type' => 'linear_down', 'parameters' => ['a' => 0.0, 'b' => 50.0]],
                ['variable_code' => 'prioritas', 'code' => 'tinggi', 'label' => 'Tinggi', 'type' => 'linear_up', 'parameters' => ['a' => 50.0, 'b' => 100.0]],
            ],
            'rules' => [
                [
                    'code' => 'R1', 'name' => 'IPK tinggi & penghasilan rendah', 'operator' => 'AND', 'is_active' => true,
                    'output' => ['variable_code' => 'prioritas', 'membership_code' => 'tinggi'],
                    'conditions' => [
                        ['variable_code' => 'ipk', 'membership_code' => 'tinggi'],
                        ['variable_code' => 'penghasilan', 'membership_code' => 'rendah'],
                    ],
                ],
                [
                    'code' => 'R2', 'name' => 'IPK rendah & penghasilan tinggi', 'operator' => 'AND', 'is_active' => true,
                    'output' => ['variable_code' => 'prioritas', 'membership_code' => 'rendah'],
                    'conditions' => [
                        ['variable_code' => 'ipk', 'membership_code' => 'rendah'],
                        ['variable_code' => 'penghasilan', 'membership_code' => 'tinggi'],
                    ],
                ],
            ],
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

    public function test_fuzzification_and_single_rule(): void
    {
        $config = $this->config();
        $result = $this->engine()->infer(
            $config['variables'],
            $config['membership_functions'],
            $config['rules'],
            ['ipk' => 3.0, 'penghasilan' => 2.0],
        );

        // IPK=3.0 → tinggi: (3.0-2.5)/(3.5-2.5)=0.5 ; rendah: 0 (x>=2.5)
        // Penghasilan=2.0 → rendah: 1.0 (x<=3.0) ; tinggi: 0 (x<=4.0)
        // R1 alpha = min(0.5, 1.0) = 0.5 ; R2 alpha = min(0,0)=0
        // Output 'tinggi' linear_up [50,100]: z = 50 + 0.5*50 = 75
        // Z = (0.5*75)/0.5 = 75
        $this->assertSame('ok', $result['status']);
        $this->assertEqualsWithDelta(75.0, $result['score'], 1e-6);

        $r1 = collect($result['rules'])->firstWhere('rule_code', 'R1');
        $this->assertEqualsWithDelta(0.5, $r1['alpha'], 1e-6);
        $this->assertEqualsWithDelta(75.0, $r1['z'], 1e-6);

        $r2 = collect($result['rules'])->firstWhere('rule_code', 'R2');
        $this->assertSame(0.0, $r2['alpha']);
        $this->assertNull($r2['z']);
    }

    public function test_two_active_rules_weighted_average(): void
    {
        $config = $this->config();
        // ipk=3.25 → tinggi 0.75, rendah 0 ; penghasilan=5.5 → rendah 0, tinggi 1.0
        // R1: min(0.75, 0)=0 ; R2: min(0,1)=0 → no applicable rule
        // Gunakan ipk=2.75, penghasilan=4.5:
        // ipk tinggi=(2.75-2.5)/1=0.25, rendah=(2.5-2.75)/0.5→0 (x>2.5)
        // penghasilan rendah=(5-4.5)/2=0.25, tinggi=(4.5-4)/2=0.25
        // R1: min(0.25,0.25)=0.25 → output tinggi z=50+0.25*50=62.5
        // R2: min(0,0.25)=0
        $result = $this->engine()->infer(
            $config['variables'],
            $config['membership_functions'],
            $config['rules'],
            ['ipk' => 2.75, 'penghasilan' => 4.5],
        );

        $this->assertSame('ok', $result['status']);
        $this->assertEqualsWithDelta(62.5, $result['score'], 1e-6);
    }

    public function test_no_applicable_rule_returns_null_score(): void
    {
        $config = $this->config();
        // ipk=3.5 → tinggi 1, rendah 0 ; penghasilan=2.0 → rendah 1, tinggi 0
        // R1: min(1,1)=1 output tinggi z=100 → score 100
        $result = $this->engine()->infer(
            $config['variables'],
            $config['membership_functions'],
            $config['rules'],
            ['ipk' => 3.5, 'penghasilan' => 2.0],
        );
        $this->assertSame('ok', $result['status']);
        $this->assertEqualsWithDelta(100.0, $result['score'], 1e-6);

        // Kasus tidak ada rule firing: ipk=2.25 (rendah 0.5, tinggi 0),
        // penghasilan=2.0 (rendah 1, tinggi 0)
        // R1: min(0,1)=0 ; R2: min(0.5,0)=0 → no_applicable_rule
        $result2 = $this->engine()->infer(
            $config['variables'],
            $config['membership_functions'],
            $config['rules'],
            ['ipk' => 2.25, 'penghasilan' => 2.0],
        );
        $this->assertSame('no_applicable_rule', $result2['status']);
        $this->assertNull($result2['score']);
    }

    public function test_or_operator(): void
    {
        $config = $this->config();
        $config['rules'] = [[
            'code' => 'R_OR', 'name' => 'OR rule', 'operator' => 'OR', 'is_active' => true,
            'output' => ['variable_code' => 'prioritas', 'membership_code' => 'tinggi'],
            'conditions' => [
                ['variable_code' => 'ipk', 'membership_code' => 'tinggi'],
                ['variable_code' => 'penghasilan', 'membership_code' => 'tinggi'],
            ],
        ]];

        // ipk=3.5→tinggi 1.0 ; penghasilan=5.5→tinggi 0.75 → alpha=max=1.0, z=100
        $result = $this->engine()->infer(
            $config['variables'],
            $config['membership_functions'],
            $config['rules'],
            ['ipk' => 3.5, 'penghasilan' => 5.5],
        );

        $this->assertSame('ok', $result['status']);
        $this->assertEqualsWithDelta(100.0, $result['score'], 1e-6);
    }

    public function test_alpha_zero_rules_do_not_affect_score(): void
    {
        $config = $this->config();
        // Tambah rule dengan alpha=0 yang output-nya akan mengubah rata-rata bila ikut.
        $config['rules'][] = [
            'code' => 'R3', 'name' => 'Dead rule', 'operator' => 'AND', 'is_active' => true,
            'output' => ['variable_code' => 'prioritas', 'membership_code' => 'rendah'],
            'conditions' => [
                ['variable_code' => 'ipk', 'membership_code' => 'rendah'],
                ['variable_code' => 'penghasilan', 'membership_code' => 'tinggi'],
            ],
        ];

        $result = $this->engine()->infer(
            $config['variables'],
            $config['membership_functions'],
            $config['rules'],
            ['ipk' => 3.0, 'penghasilan' => 2.0],
        );

        // R3 alpha=0 (ipk rendah=0 pada x=3.0≥2.5, penghasilan tinggi=0 pada x=2.0≤4.0)
        // → tidak memengaruhi; score tetap 75.
        $this->assertSame('ok', $result['status']);
        $this->assertEqualsWithDelta(75.0, $result['score'], 1e-6);

        // Verifikasi: hanya 1 rule aktif (R1), R2 dan R3 alpha=0.
        $this->assertSame(1, $result['active_rules']);
        $this->assertSame(3, $result['total_rules']);

        // Denominator harus 0.5 (alpha R1 saja).
        $this->assertEqualsWithDelta(0.5, $result['defuzzification']['denominator'], 1e-6);

        // Numerator harus 0.5 × 75 = 37.5.
        $this->assertEqualsWithDelta(37.5, $result['defuzzification']['numerator'], 1e-6);

        // R3 harus alpha=0 dan z=null.
        $r3 = collect($result['rules'])->firstWhere('rule_code', 'R3');
        $this->assertSame(0.0, $r3['alpha']);
        $this->assertNull($r3['z']);
        $this->assertNull($r3['weighted']);
    }
}
