<?php

declare(strict_types=1);

namespace App\Services\ScholarshipDss\FuzzyEngine;

/**
 * STEP 3–4 — Rule Evaluation & alpha-predicate.
 *
 * Operator rule:
 * - AND : alpha = min(degree seluruh kondisi)
 * - OR  : alpha = max(degree seluruh kondisi)
 *
 * Rule tanpa kondisi tidak mungkin firing (alpha = 0) dan ditandai invalid
 * oleh RuleValidationService.
 */
final class RuleEvaluationService
{
    public const OPERATOR_AND = 'AND';

    public const OPERATOR_OR = 'OR';

    /**
     * @param  array<int, array<string, mixed>>  $rules
     * @param  array<string, array<string, float>>  $degreeMap  hasil FuzzificationService::degreeMap
     * @return array<int, array<string, mixed>>
     */
    public function evaluate(array $rules, array $degreeMap): array
    {
        $evaluated = [];

        foreach ($rules as $rule) {
            $conditions = $rule['conditions'] ?? [];
            $operator = strtoupper((string) ($rule['operator'] ?? self::OPERATOR_AND));
            $operator = $operator === self::OPERATOR_OR ? self::OPERATOR_OR : self::OPERATOR_AND;

            $degrees = [];
            $missing = false;

            foreach ($conditions as $condition) {
                $varCode = $condition['variable_code'];
                $mfCode = $condition['membership_code'];

                $degree = $degreeMap[$varCode][$mfCode] ?? null;

                if ($degree === null) {
                    $missing = true;
                }

                $degrees[] = [
                    'variable_code' => $varCode,
                    'variable_name' => $condition['variable_name'] ?? $varCode,
                    'membership_code' => $mfCode,
                    'membership_label' => $condition['membership_label'] ?? $mfCode,
                    'degree' => $degree === null ? null : round($degree, 6),
                ];
            }

            $alpha = $this->aggregate($degrees, $operator, $missing);

            $evaluated[] = [
                'rule_code' => $rule['code'],
                'rule_name' => $rule['name'] ?? $rule['code'],
                'operator' => $operator,
                'conditions' => $degrees,
                'alpha' => round($alpha, 6),
                'output' => $rule['output'] ?? null,
            ];
        }

        return $evaluated;
    }

    private function aggregate(array $degrees, string $operator, bool $missing): float
    {
        if ($degrees === [] || $missing) {
            return 0.0;
        }

        $values = array_map(
            static fn (array $d): float => $d['degree'] ?? 0.0,
            $degrees,
        );

        return $operator === self::OPERATOR_OR
            ? max($values)
            : min($values);
    }
}
