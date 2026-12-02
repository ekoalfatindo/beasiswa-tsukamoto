<?php

declare(strict_types=1);

namespace App\Services\ScholarshipDss\FuzzyEngine;

/**
 * STEP 2 — Fuzzification.
 *
 * Mengubah nilai crisp input menjadi derajat keanggotaan (membership degree)
 * untuk setiap fuzzy set pada setiap variabel input.
 *
 * Format konfigurasi netral (tidak terikat Eloquent) supaya engine dapat
 * diuji dan dipakai ulang oleh simulation maupun official assessment:
 *
 * variables: [
 *   ['code' => 'ipk', 'role' => 'input', 'domain_min' => 0, 'domain_max' => 4, ...]
 * ]
 * membership_functions: [
 *   ['variable_code' => 'ipk', 'code' => 'rendah', 'label' => 'Rendah',
 *    'type' => 'linear_down', 'parameters' => ['a' => .., 'b' => ..]]
 * ]
 */
final class FuzzificationService
{
    public function __construct(private readonly MembershipFunctionService $membership) {}

    /**
     * @param  array<int, array<string, mixed>>  $variables
     * @param  array<int, array<string, mixed>>  $membershipFunctions
     * @param  array<string, float>  $inputs  nilai crisp per kode variabel
     * @return array<int, array<string, mixed>>
     */
    public function evaluate(array $variables, array $membershipFunctions, array $inputs): array
    {
        $functionsByVariable = [];
        foreach ($membershipFunctions as $mf) {
            $functionsByVariable[$mf['variable_code']][] = $mf;
        }

        $result = [];

        foreach ($variables as $variable) {
            if (($variable['role'] ?? 'input') !== 'input' || ($variable['is_active'] ?? true) === false) {
                continue;
            }

            $code = $variable['code'];

            if (! array_key_exists($code, $inputs)) {
                continue;
            }

            $x = (float) $inputs[$code];
            $min = isset($variable['domain_min']) ? (float) $variable['domain_min'] : null;
            $max = isset($variable['domain_max']) ? (float) $variable['domain_max'] : null;

            // Input di luar domain tetap dievaluasi oleh MF (MF menentukan
            // nilainya sendiri), tetapi dicatat sebagai di luar domain.
            $outOfDomain = ($min !== null && $x < $min) || ($max !== null && $x > $max);

            $sets = [];
            foreach ($functionsByVariable[$code] ?? [] as $mf) {
                $degree = $this->membership->evaluate(
                    $mf['type'],
                    $mf['parameters'],
                    $x,
                );

                $sets[] = [
                    'code' => $mf['code'],
                    'label' => $mf['label'] ?? $mf['code'],
                    'membership' => round($degree, 6),
                ];
            }

            $result[] = [
                'variable_code' => $code,
                'variable_name' => $variable['name'] ?? $code,
                'unit' => $variable['unit'] ?? null,
                'input_value' => $x,
                'out_of_domain' => $outOfDomain,
                'sets' => $sets,
            ];
        }

        return $result;
    }

    /**
     * Lookup cepat: [variable_code][mf_code] => degree.
     *
     * @param  array<int, array<string, mixed>>  $fuzzification
     * @return array<string, array<string, float>>
     */
    public function degreeMap(array $fuzzification): array
    {
        $map = [];

        foreach ($fuzzification as $variable) {
            foreach ($variable['sets'] as $set) {
                $map[$variable['variable_code']][$set['code']] = $set['membership'];
            }
        }

        return $map;
    }
}
