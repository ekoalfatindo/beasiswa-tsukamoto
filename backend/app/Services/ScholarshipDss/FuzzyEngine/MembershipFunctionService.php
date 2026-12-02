<?php

declare(strict_types=1);

namespace App\Services\ScholarshipDss\FuzzyEngine;

use InvalidArgumentException;

/**
 * Evaluasi dan inversi membership function fuzzy.
 *
 * Tipe yang didukung:
 * - linear_up   : naik 0 -> 1 pada [a, b]
 * - linear_down : turun 1 -> 0 pada [a, b]
 * - triangular  : (a, b, c)
 * - trapezoidal : (a, b, c, d)
 *
 * Parameter disimpan sebagai array asosiatif:
 *   linear_*    => ['a' => float, 'b' => float]
 *   triangular  => ['a' => float, 'b' => float, 'c' => float]
 *   trapezoidal => ['a' => float, 'b' => float, 'c' => float, 'd' => float]
 */
final class MembershipFunctionService
{
    public const TYPES = ['linear_up', 'linear_down', 'triangular', 'trapezoidal'];

    /** Tipe yang monoton dan dapat diinversi untuk Tsukamoto z-value. */
    public const MONOTONIC_TYPES = ['linear_up', 'linear_down'];

    /**
     * Nilai keanggotaan mu(x) pada titik x.
     */
    public function evaluate(string $type, array $params, float $x): float
    {
        $this->assertValidParams($type, $params);

        $value = match ($type) {
            'linear_up' => $this->linearUp($x, $params['a'], $params['b']),
            'linear_down' => $this->linearDown($x, $params['a'], $params['b']),
            'triangular' => $this->triangular($x, $params['a'], $params['b'], $params['c']),
            'trapezoidal' => $this->trapezoidal(
                $x,
                $params['a'],
                $params['b'],
                $params['c'],
                $params['d'],
            ),
            default => throw new InvalidArgumentException("Tipe membership function tidak dikenal: {$type}"),
        };

        return max(0.0, min(1.0, $value));
    }

    /**
     * Inverse membership function: cari x sedemikian hingga mu(x) = alpha.
     * Hanya berlaku untuk tipe monoton (linear_up / linear_down).
     */
    public function inverse(string $type, array $params, float $alpha): float
    {
        $this->assertValidParams($type, $params);

        if (! in_array($type, self::MONOTONIC_TYPES, true)) {
            throw new InvalidArgumentException(
                "Inverse hanya didukung untuk membership function monoton (linear_up/linear_down), got: {$type}"
            );
        }

        $alpha = max(0.0, min(1.0, $alpha));
        [$a, $b] = [(float) $params['a'], (float) $params['b']];

        if ($a === $b) {
            return $alpha >= 0.5 ? $b : $a;
        }

        return match ($type) {
            'linear_up' => $a + $alpha * ($b - $a),
            'linear_down' => $b - $alpha * ($b - $a),
            default => throw new InvalidArgumentException("Tipe tidak didukung: {$type}"),
        };
    }

    /**
     * Apakah membership function ini monoton (syarat output Tsukamoto).
     */
    public function isMonotonic(string $type, array $params): bool
    {
        return in_array($type, self::MONOTONIC_TYPES, true)
            && $this->paramsAreValid($type, $params);
    }

    /**
     * Validasi parameter; melempar InvalidArgumentException bila tidak valid.
     */
    public function assertValidParams(string $type, array $params): void
    {
        if (! $this->paramsAreValid($type, $params)) {
            throw new InvalidArgumentException(
                "Parameter membership function '{$type}' tidak valid: ".json_encode($params)
            );
        }
    }

    public function paramsAreValid(string $type, array $params): bool
    {
        $keys = match ($type) {
            'linear_up', 'linear_down' => ['a', 'b'],
            'triangular' => ['a', 'b', 'c'],
            'trapezoidal' => ['a', 'b', 'c', 'd'],
            default => null,
        };

        if ($keys === null) {
            return false;
        }

        foreach ($keys as $key) {
            if (! isset($params[$key]) || ! is_numeric($params[$key])) {
                return false;
            }
        }

        $values = array_values(array_map(
            'floatval',
            array_intersect_key($params, array_flip($keys)),
        ));
        $sorted = $values;
        sort($sorted);

        // Parameter harus terurut a <= b <= c <= d dan tidak semua sama.
        return $values === $sorted && count(array_unique($sorted)) >= 2;
    }

    /**
     * Sampling kurva untuk visualisasi (dipakai API chart).
     *
     * @return array<int, array{x: float, y: float}>
     */
    public function sample(string $type, array $params, float $min, float $max, int $points = 100): array
    {
        $this->assertValidParams($type, $params);
        $points = max(10, min($points, 500));

        $result = [];
        $step = ($max - $min) / ($points - 1);

        for ($i = 0; $i < $points; $i++) {
            $x = $min + $step * $i;
            $result[] = [
                'x' => round($x, 6),
                'y' => round($this->evaluate($type, $params, $x), 6),
            ];
        }

        return $result;
    }

    private function linearUp(float $x, float $a, float $b): float
    {
        if ($a === $b) {
            return $x >= $b ? 1.0 : 0.0;
        }

        if ($x <= $a) {
            return 0.0;
        }

        if ($x >= $b) {
            return 1.0;
        }

        return ($x - $a) / ($b - $a);
    }

    private function linearDown(float $x, float $a, float $b): float
    {
        if ($a === $b) {
            return $x <= $a ? 1.0 : 0.0;
        }

        if ($x <= $a) {
            return 1.0;
        }

        if ($x >= $b) {
            return 0.0;
        }

        return ($b - $x) / ($b - $a);
    }

    private function triangular(float $x, float $a, float $b, float $c): float
    {
        // Puncak diperiksa lebih dulu: untuk parameter degenerate (a=b atau
        // b=c) titik puncak tetap bernilai 1, bukan 0.
        if ($x === $b) {
            return 1.0;
        }

        if ($x <= $a || $x >= $c) {
            return 0.0;
        }

        if ($x < $b) {
            return $b === $a ? 0.0 : ($x - $a) / ($b - $a);
        }

        return $c === $b ? 0.0 : ($c - $x) / ($c - $b);
    }

    private function trapezoidal(float $x, float $a, float $b, float $c, float $d): float
    {
        if ($x <= $a || $x >= $d) {
            return 0.0;
        }

        if ($x >= $b && $x <= $c) {
            return 1.0;
        }

        if ($x < $b) {
            return $b === $a ? 0.0 : ($x - $a) / ($b - $a);
        }

        return $d === $c ? 0.0 : ($d - $x) / ($d - $c);
    }
}
