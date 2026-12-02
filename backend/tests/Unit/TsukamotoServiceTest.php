<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\TsukamotoService;
use PHPUnit\Framework\TestCase;

class TsukamotoServiceTest extends TestCase
{
    private TsukamotoService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new TsukamotoService;
    }

    public function test_extreme_low_ipk_and_low_income_returns_lowest_rule_output(): void
    {
        $result = $this->service->calculate(1.5, 2_000_000);

        $this->assertSame(20.0, $result['score']);
    }

    public function test_best_ipk_and_lowest_income_returns_highest_rule_output(): void
    {
        $result = $this->service->calculate(4.0, 2_000_000);

        $this->assertSame(95.0, $result['score']);
    }

    public function test_score_uses_income_in_millions_not_raw_rupiah(): void
    {
        $result = $this->service->calculate(3.1, 3_250_000);

        $this->assertSame(75.0, $result['score']);
        $this->assertSame(3.25, $result['detail']['income_in_millions']);
    }

    public function test_high_income_caps_at_the_high_income_rule(): void
    {
        $result = $this->service->calculate(2.2, 5_500_000);

        $this->assertSame(30.0, $result['score']);
    }

    public function test_membership_degrees_are_computed_per_category(): void
    {
        $ipk = $this->service->ipkMembership(2.6);
        $income = $this->service->incomeMembership(3.0);

        $this->assertSame(['rendah' => 0.0, 'sedang' => 0.5, 'tinggi' => 0.5, 'istimewa' => 0.0], $ipk);
        $this->assertSame(['rendah' => 0.0, 'sedang' => 1.0, 'tinggi' => 0.0], $income);
    }

    public function test_boundaries_apply_the_expected_membership(): void
    {
        $this->assertSame(1.0, $this->service->ipkMembership(1.8)['rendah']);
        $this->assertSame(0.0, $this->service->ipkMembership(2.0)['rendah']);
        $this->assertSame(1.0, $this->service->ipkMembership(2.5)['sedang']);
        $this->assertSame(1.0, $this->service->ipkMembership(3.2)['istimewa']);
        $this->assertSame(1.0, $this->service->incomeMembership(2.5)['rendah']);
        $this->assertSame(1.0, $this->service->incomeMembership(5.0)['tinggi']);
    }

    public function test_every_rule_is_evaluated_and_reported(): void
    {
        $result = $this->service->calculate(2.6, 4_000_000);

        $this->assertCount(12, $result['detail']['rules']);
        $this->assertSame(TsukamotoService::RULES[0]['output'], $result['detail']['rules'][0]['output']);

        foreach ($result['detail']['rules'] as $rule) {
            $this->assertGreaterThanOrEqual(0.0, $rule['alpha']);
            $this->assertLessThanOrEqual(1.0, $rule['alpha']);
        }

        $this->assertGreaterThanOrEqual(0.0, $result['score']);
        $this->assertLessThanOrEqual(100.0, $result['score']);
    }

    public function test_inputs_are_clamped_to_valid_ranges(): void
    {
        $above = $this->service->calculate(9.9, 2_000_000);
        $below = $this->service->calculate(-1, -500_000);

        $this->assertSame(95.0, $above['score']);
        $this->assertSame(0.0, $below['detail']['income_in_millions']);
        $this->assertSame(20.0, $below['score']);
    }

    public function test_calculation_is_deterministic(): void
    {
        $first = $this->service->calculate(3.05, 2_999_999);
        $second = $this->service->calculate(3.05, 2_999_999);

        $this->assertSame($first, $second);
    }
}
