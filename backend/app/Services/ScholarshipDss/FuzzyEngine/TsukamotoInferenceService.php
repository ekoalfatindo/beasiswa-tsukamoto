<?php

declare(strict_types=1);

namespace App\Services\ScholarshipDss\FuzzyEngine;

/**
 * Fuzzy Tsukamoto Inference Engine.
 *
 * STEP 5–6 — Untuk setiap rule yang firing (alpha > 0):
 *   z_i = inverse membership function output pada alpha_i
 *
 * Defuzzifikasi weighted average:
 *   Z = sum(alpha_i * z_i) / sum(alpha_i)
 *
 * Jika tidak ada rule yang firing, status = 'no_applicable_rule' dan score
 * bernilai null — bukan 0, agar tidak disalahartikan sebagai hasil penilaian.
 */
final class TsukamotoInferenceService
{
    public const STATUS_OK = 'ok';

    public const STATUS_NO_APPLICABLE_RULE = 'no_applicable_rule';

    public function __construct(
        private readonly FuzzificationService $fuzzification,
        private readonly RuleEvaluationService $ruleEvaluation,
        private readonly MembershipFunctionService $membership,
    ) {}

    /**
     * @param  array<int, array<string, mixed>>  $variables
     * @param  array<int, array<string, mixed>>  $membershipFunctions
     * @param  array<int, array<string, mixed>>  $rules  hanya rule aktif
     * @param  array<string, float>  $inputs
     * @return array<string, mixed> detail perhitungan lengkap untuk explainability
     */
    public function infer(array $variables, array $membershipFunctions, array $rules, array $inputs): array
    {
        $fuzzification = $this->fuzzification->evaluate($variables, $membershipFunctions, $inputs);
        $degreeMap = $this->fuzzification->degreeMap($fuzzification);

        $evaluatedRules = $this->ruleEvaluation->evaluate($rules, $degreeMap);

        // Index output membership function per (variable_code, mf_code).
        $outputFunctions = [];
        foreach ($membershipFunctions as $mf) {
            $outputFunctions[$mf['variable_code']][$mf['code']] = $mf;
        }

        $numerator = 0.0;
        $denominator = 0.0;
        $ruleDetails = [];

        foreach ($evaluatedRules as $rule) {
            $alpha = $rule['alpha'];
            $output = $rule['output'] ?? [];

            $z = null;
            $outputError = null;

            if ($alpha > 0.0 && $output !== []) {
                $outVar = $output['variable_code'] ?? null;
                $outMf = $output['membership_code'] ?? null;
                $mf = $outVar !== null ? ($outputFunctions[$outVar][$outMf] ?? null) : null;

                if ($mf === null) {
                    $outputError = 'Output fuzzy set tidak ditemukan pada konfigurasi.';
                } elseif (! $this->membership->isMonotonic($mf['type'], $mf['parameters'])) {
                    $outputError = "Output '{$mf['label']}' bukan fungsi monoton; inverse Tsukamoto tidak tersedia.";
                } else {
                    try {
                        $z = $this->membership->inverse($mf['type'], $mf['parameters'], $alpha);
                    } catch (\Throwable $e) {
                        $outputError = 'Gagal menghitung z-value: '.$e->getMessage();
                    }
                }
            }

            $contribution = ($alpha > 0.0 && $z !== null) ? $alpha * $z : null;

            if ($alpha > 0.0 && $z !== null) {
                $numerator += $contribution;
                $denominator += $alpha;
            }

            $ruleDetails[] = [
                'rule_code' => $rule['rule_code'],
                'rule_name' => $rule['rule_name'],
                'operator' => $rule['operator'],
                'conditions' => $rule['conditions'],
                'alpha' => $alpha,
                'output' => $output + [
                    'variable_code' => $output['variable_code'] ?? null,
                    'membership_code' => $output['membership_code'] ?? null,
                ],
                'z' => $z === null ? null : round($z, 6),
                'output_error' => $outputError,
                'weighted' => $contribution === null ? null : round($contribution, 6),
            ];
        }

        $score = null;
        $status = self::STATUS_NO_APPLICABLE_RULE;

        if ($denominator > 0.0) {
            $score = $numerator / $denominator;
            $status = self::STATUS_OK;
        }

        return [
            'status' => $status,
            'score' => $score === null ? null : round($score, 4),
            'fuzzification' => $fuzzification,
            'rules' => $ruleDetails,
            'defuzzification' => [
                'numerator' => round($numerator, 6),
                'denominator' => round($denominator, 6),
                'formula' => 'Z = Σ(αᵢ × zᵢ) / Σαᵢ',
            ],
            'active_rules' => count(array_filter($ruleDetails, fn (array $r): bool => $r['alpha'] > 0.0)),
            'total_rules' => count($ruleDetails),
        ];
    }
}
