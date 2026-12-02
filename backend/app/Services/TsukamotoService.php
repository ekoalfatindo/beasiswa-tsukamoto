<?php

declare(strict_types=1);

namespace App\Services;

final class TsukamotoService
{
    /**
     * Aturan fuzzy: [kategori IPK, kategori penghasilan, output].
     *
     * @var array<int, array{ipk: string, penghasilan: string, output: float}>
     */
    public const RULES = [
        ['ipk' => 'rendah', 'penghasilan' => 'rendah', 'output' => 20.0],
        ['ipk' => 'rendah', 'penghasilan' => 'sedang', 'output' => 15.0],
        ['ipk' => 'rendah', 'penghasilan' => 'tinggi', 'output' => 10.0],
        ['ipk' => 'sedang', 'penghasilan' => 'rendah', 'output' => 50.0],
        ['ipk' => 'sedang', 'penghasilan' => 'sedang', 'output' => 40.0],
        ['ipk' => 'sedang', 'penghasilan' => 'tinggi', 'output' => 30.0],
        ['ipk' => 'tinggi', 'penghasilan' => 'rendah', 'output' => 75.0],
        ['ipk' => 'tinggi', 'penghasilan' => 'sedang', 'output' => 65.0],
        ['ipk' => 'tinggi', 'penghasilan' => 'tinggi', 'output' => 55.0],
        ['ipk' => 'istimewa', 'penghasilan' => 'rendah', 'output' => 95.0],
        ['ipk' => 'istimewa', 'penghasilan' => 'sedang', 'output' => 85.0],
        ['ipk' => 'istimewa', 'penghasilan' => 'tinggi', 'output' => 75.0],
    ];

    /**
     * @return array{score: float, detail: array<string, mixed>}
     */
    public function calculate(float $ipk, int $penghasilanOrtu): array
    {
        $ipk = max(0.0, min(4.0, $ipk));
        $incomeInMillions = max(0, $penghasilanOrtu) / 1_000_000;

        $ipkMembership = $this->ipkMembership($ipk);
        $incomeMembership = $this->incomeMembership($incomeInMillions);

        $numerator = 0.0;
        $denominator = 0.0;
        $rules = [];

        foreach (self::RULES as $rule) {
            $alpha = min(
                $ipkMembership[$rule['ipk']],
                $incomeMembership[$rule['penghasilan']],
            );

            $weighted = $alpha * $rule['output'];
            $numerator += $weighted;
            $denominator += $alpha;

            $rules[] = [
                'ipk' => $rule['ipk'],
                'penghasilan' => $rule['penghasilan'],
                'output' => $rule['output'],
                'alpha' => round($alpha, 4),
                'weighted' => round($weighted, 4),
            ];
        }

        $score = $denominator > 0 ? $numerator / $denominator : 0.0;
        $score = max(0.0, min(100.0, $score));

        return [
            'score' => round($score, 2),
            'detail' => [
                'income_in_millions' => round($incomeInMillions, 4),
                'membership' => [
                    'ipk' => $this->roundMembership($ipkMembership),
                    'penghasilan' => $this->roundMembership($incomeMembership),
                ],
                'rules' => $rules,
            ],
        ];
    }

    /**
     * @return array{rendah: float, sedang: float, tinggi: float, istimewa: float}
     */
    public function ipkMembership(float $ipk): array
    {
        return [
            'rendah' => $this->linearDown($ipk, 1.8, 2.0),
            'sedang' => $this->trapezoid($ipk, 1.8, 2.0, 2.5, 2.7),
            'tinggi' => $this->trapezoid($ipk, 2.5, 2.7, 3.0, 3.2),
            'istimewa' => $this->linearUp($ipk, 3.0, 3.2),
        ];
    }

    /**
     * @return array{rendah: float, sedang: float, tinggi: float}
     */
    public function incomeMembership(float $incomeInMillions): array
    {
        return [
            'rendah' => $this->linearDown($incomeInMillions, 2.5, 3.0),
            'sedang' => $this->trapezoid($incomeInMillions, 2.5, 3.0, 4.5, 5.0),
            'tinggi' => $this->linearUp($incomeInMillions, 4.5, 5.0),
        ];
    }

    private function linearDown(float $x, float $a, float $b): float
    {
        if ($x <= $a) {
            return 1.0;
        }

        if ($x >= $b) {
            return 0.0;
        }

        return ($b - $x) / ($b - $a);
    }

    private function linearUp(float $x, float $a, float $b): float
    {
        if ($x <= $a) {
            return 0.0;
        }

        if ($x >= $b) {
            return 1.0;
        }

        return ($x - $a) / ($b - $a);
    }

    private function trapezoid(float $x, float $a, float $b, float $c, float $d): float
    {
        if ($x <= $a || $x >= $d) {
            return 0.0;
        }

        if ($x >= $b && $x <= $c) {
            return 1.0;
        }

        if ($x < $b) {
            return ($x - $a) / ($b - $a);
        }

        return ($d - $x) / ($d - $c);
    }

    /**
     * @param  array<string, float>  $membership
     * @return array<string, float>
     */
    private function roundMembership(array $membership): array
    {
        return array_map(
            static fn (float $value): float => round($value, 4),
            $membership,
        );
    }
}
