<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\ScholarshipDss\FuzzyEngine\MembershipFunctionService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MembershipFunctionServiceTest extends TestCase
{
    private MembershipFunctionService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new MembershipFunctionService;
    }

    public function test_linear_up_boundaries(): void
    {
        $p = ['a' => 2.0, 'b' => 3.0];
        $this->assertSame(0.0, $this->service->evaluate('linear_up', $p, 1.5));
        $this->assertSame(0.0, $this->service->evaluate('linear_up', $p, 2.0));
        $this->assertSame(1.0, $this->service->evaluate('linear_up', $p, 3.0));
        $this->assertSame(1.0, $this->service->evaluate('linear_up', $p, 4.0));
        $this->assertEqualsWithDelta(0.5, $this->service->evaluate('linear_up', $p, 2.5), 1e-9);
    }

    public function test_linear_down_boundaries(): void
    {
        $p = ['a' => 2.0, 'b' => 3.0];
        $this->assertSame(1.0, $this->service->evaluate('linear_down', $p, 1.5));
        $this->assertSame(1.0, $this->service->evaluate('linear_down', $p, 2.0));
        $this->assertSame(0.0, $this->service->evaluate('linear_down', $p, 3.0));
        $this->assertSame(0.0, $this->service->evaluate('linear_down', $p, 4.0));
        $this->assertEqualsWithDelta(0.5, $this->service->evaluate('linear_down', $p, 2.5), 1e-9);
    }

    public function test_triangular(): void
    {
        $p = ['a' => 0.0, 'b' => 5.0, 'c' => 10.0];
        $this->assertSame(0.0, $this->service->evaluate('triangular', $p, -1));
        $this->assertSame(0.0, $this->service->evaluate('triangular', $p, 0));
        $this->assertSame(1.0, $this->service->evaluate('triangular', $p, 5));
        $this->assertSame(0.0, $this->service->evaluate('triangular', $p, 10));
        $this->assertEqualsWithDelta(0.4, $this->service->evaluate('triangular', $p, 2), 1e-9);
        $this->assertEqualsWithDelta(0.4, $this->service->evaluate('triangular', $p, 8), 1e-9);
    }

    public function test_trapezoidal(): void
    {
        $p = ['a' => 0.0, 'b' => 2.0, 'c' => 4.0, 'd' => 6.0];
        $this->assertSame(0.0, $this->service->evaluate('trapezoidal', $p, -1));
        $this->assertSame(0.0, $this->service->evaluate('trapezoidal', $p, 0));
        $this->assertEqualsWithDelta(0.5, $this->service->evaluate('trapezoidal', $p, 1), 1e-9);
        $this->assertSame(1.0, $this->service->evaluate('trapezoidal', $p, 2));
        $this->assertSame(1.0, $this->service->evaluate('trapezoidal', $p, 3));
        $this->assertSame(1.0, $this->service->evaluate('trapezoidal', $p, 4));
        $this->assertEqualsWithDelta(0.5, $this->service->evaluate('trapezoidal', $p, 5), 1e-9);
        $this->assertSame(0.0, $this->service->evaluate('trapezoidal', $p, 6));
    }

    public function test_membership_always_within_0_1(): void
    {
        $cases = [
            ['linear_up', ['a' => 0, 'b' => 10]],
            ['linear_down', ['a' => 0, 'b' => 10]],
            ['triangular', ['a' => 0, 'b' => 5, 'c' => 10]],
            ['trapezoidal', ['a' => 0, 'b' => 2, 'c' => 8, 'd' => 10]],
        ];

        foreach ($cases as [$type, $params]) {
            for ($x = -5; $x <= 15; $x += 0.37) {
                $v = $this->service->evaluate($type, $params, $x);
                $this->assertGreaterThanOrEqual(0.0, $v);
                $this->assertLessThanOrEqual(1.0, $v);
            }
        }
    }

    public function test_invalid_params_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->evaluate('linear_up', ['a' => 5, 'b' => 2], 3.0);
    }

    public function test_unknown_type_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->evaluate('gaussian', ['a' => 0, 'b' => 1], 0.5);
    }

    public function test_inverse_linear_up(): void
    {
        $p = ['a' => 0.0, 'b' => 100.0];
        $this->assertEqualsWithDelta(50.0, $this->service->inverse('linear_up', $p, 0.5), 1e-9);
        $this->assertEqualsWithDelta(0.0, $this->service->inverse('linear_up', $p, 0.0), 1e-9);
        $this->assertEqualsWithDelta(100.0, $this->service->inverse('linear_up', $p, 1.0), 1e-9);
    }

    public function test_inverse_linear_down(): void
    {
        $p = ['a' => 0.0, 'b' => 100.0];
        // linear_down: mu=1 pada x<=a, 0 pada x>=b → x = b - alpha*(b-a)
        $this->assertEqualsWithDelta(50.0, $this->service->inverse('linear_down', $p, 0.5), 1e-9);
        $this->assertEqualsWithDelta(100.0, $this->service->inverse('linear_down', $p, 0.0), 1e-9);
        $this->assertEqualsWithDelta(0.0, $this->service->inverse('linear_down', $p, 1.0), 1e-9);
    }

    public function test_inverse_non_monotonic_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->inverse('triangular', ['a' => 0, 'b' => 5, 'c' => 10], 0.5);
    }

    public function test_inverse_roundtrip(): void
    {
        $p = ['a' => 20.0, 'b' => 80.0];
        foreach ([0.1, 0.25, 0.5, 0.75, 0.9] as $alpha) {
            $z = $this->service->inverse('linear_up', $p, $alpha);
            $mu = $this->service->evaluate('linear_up', $p, $z);
            $this->assertEqualsWithDelta($alpha, $mu, 1e-9);
        }
    }

    public function test_degenerate_parameters_rejected(): void
    {
        // a == b tidak valid menurut validasi parameter (mencegah ambiguitas).
        $this->expectException(InvalidArgumentException::class);
        $this->service->evaluate('linear_up', ['a' => 5.0, 'b' => 5.0], 5.0);
    }
}
