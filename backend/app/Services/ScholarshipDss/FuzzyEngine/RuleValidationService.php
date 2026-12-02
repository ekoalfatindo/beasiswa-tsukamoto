<?php

declare(strict_types=1);

namespace App\Services\ScholarshipDss\FuzzyEngine;

/**
 * Rule & configuration validation engine.
 *
 * Menghasilkan daftar issue dengan severity:
 * - error   : konfigurasi invalid, tidak boleh dipakai assessment resmi
 * - warning : konfigurasi meragukan, boleh dipakai namun harus ditinjau
 * - info    : catatan
 */
final class RuleValidationService
{
    public const SEVERITY_ERROR = 'error';

    public const SEVERITY_WARNING = 'warning';

    public const SEVERITY_INFO = 'info';

    public const STATUS_VALID = 'valid';

    public const STATUS_WARNING = 'warning';

    public const STATUS_INVALID = 'invalid';

    /**
     * @param  array<string, mixed>  $config  hasil ConfigurationResolver::resolve()
     * @return array{status: string, issues: array<int, array{severity: string, code: string, message: string, rule_code?: string}>}
     */
    public function validate(array $config, bool $includeInactiveRules = false): array
    {
        $issues = [];
        $add = function (string $severity, string $code, string $message, ?string $ruleCode = null) use (&$issues): void {
            $issue = ['severity' => $severity, 'code' => $code, 'message' => $message];
            if ($ruleCode !== null) {
                $issue['rule_code'] = $ruleCode;
            }
            $issues[] = $issue;
        };

        $variables = collect($config['variables'] ?? [])->keyBy('code');
        $functions = collect($config['membership_functions'] ?? []);
        $functionsByVar = $functions->groupBy('variable_code');
        $rules = collect($config['rules'] ?? [])
            ->when(! $includeInactiveRules, fn ($c) => $c->where('is_active', true));

        // --- Variabel ---
        foreach ($variables as $var) {
            $code = $var['code'];
            if ((float) ($var['domain_max'] ?? 0) <= (float) ($var['domain_min'] ?? 0)) {
                $add(self::SEVERITY_ERROR, 'invalid_domain', "Domain variabel '{$code}' tidak valid (min >= max).", null);
            }

            $varFunctions = $functionsByVar->get($code, collect());
            if ($varFunctions->isEmpty()) {
                $add(self::SEVERITY_ERROR, 'no_membership_functions', "Variabel '{$code}' tidak memiliki membership function.");
            }
        }

        // --- Membership function ---
        $membership = new MembershipFunctionService;
        foreach ($functions as $mf) {
            if (! in_array($mf['type'] ?? '', MembershipFunctionService::TYPES, true)) {
                $add(self::SEVERITY_ERROR, 'invalid_mf_type', "Tipe membership function '{$mf['type']}' tidak dikenal pada {$mf['variable_code']}/{$mf['code']}.");

                continue;
            }

            try {
                $membership->assertValidParams($mf['type'], $mf['parameters'] ?? []);
            } catch (\Throwable $e) {
                $add(self::SEVERITY_ERROR, 'invalid_mf_params', "Parameter MF {$mf['variable_code']}/{$mf['code']} invalid: {$e->getMessage()}");
            }
        }

        // --- Output variable & monotonic ---
        $outputVariables = collect($config['variables'] ?? [])->where('role', 'output');
        if ($outputVariables->isEmpty()) {
            $add(self::SEVERITY_ERROR, 'no_output_variable', 'Konfigurasi tidak memiliki variabel output.');
        }

        foreach ($outputVariables as $outVar) {
            $outFunctions = $functionsByVar->get($outVar['code'], collect());
            if ($outFunctions->isEmpty()) {
                $add(self::SEVERITY_ERROR, 'no_output_mf', "Variabel output '{$outVar['code']}' tidak memiliki membership function.");
            }
            foreach ($outFunctions as $mf) {
                if (! $membership->isMonotonic($mf['type'] ?? '', $mf['parameters'] ?? [])) {
                    $add(
                        self::SEVERITY_ERROR,
                        'non_monotonic_output',
                        "Output '{$outVar['code']}/{$mf['code']}' bukan fungsi monoton; inverse Tsukamoto tidak tersedia.",
                    );
                }
            }
        }

        // --- Rules ---
        if ($rules->isEmpty()) {
            $add(self::SEVERITY_ERROR, 'empty_rule_base', 'Rule base kosong; tidak ada rule aktif.');
        }

        $seenSignatures = [];
        $usedVariables = [];

        foreach ($rules as $rule) {
            $ruleCode = $rule['code'] ?? '(tanpa kode)';
            $conditions = $rule['conditions'] ?? [];

            if ($conditions === []) {
                $add(self::SEVERITY_ERROR, 'empty_rule', "Rule {$ruleCode} tidak memiliki kondisi.", $ruleCode);

                continue;
            }

            $output = $rule['output'] ?? null;
            if (! is_array($output) || ($output['variable_code'] ?? null) === null || ($output['membership_code'] ?? null) === null) {
                $add(self::SEVERITY_ERROR, 'invalid_output', "Rule {$ruleCode} tidak memiliki output fuzzy yang valid.", $ruleCode);
            } else {
                $outVar = $output['variable_code'];
                $outMf = $output['membership_code'];
                $mf = $functions->first(
                    fn ($f) => $f['variable_code'] === $outVar && $f['code'] === $outMf
                );
                if ($mf === null) {
                    $add(self::SEVERITY_ERROR, 'unknown_output', "Rule {$ruleCode} merujuk output yang tidak ada: {$outVar}/{$outMf}.", $ruleCode);
                } else {
                    $outVarModel = $outputVariables->firstWhere('code', $outVar);
                    if ($outVarModel === null) {
                        $add(self::SEVERITY_ERROR, 'output_not_output_role', "Rule {$ruleCode} output merujuk variabel non-output '{$outVar}'.", $ruleCode);
                    } elseif (! $membership->isMonotonic($mf['type'], $mf['parameters'])) {
                        $add(self::SEVERITY_ERROR, 'non_monotonic_output', "Rule {$ruleCode} menggunakan output non-monoton '{$outVar}/{$outMf}'.", $ruleCode);
                    }
                }
            }

            // Kondisi
            $signatureParts = [];
            foreach ($conditions as $condition) {
                $varCode = $condition['variable_code'] ?? null;
                $mfCode = $condition['membership_code'] ?? null;

                if ($varCode === null || $mfCode === null) {
                    $add(self::SEVERITY_ERROR, 'invalid_condition', "Rule {$ruleCode} memiliki kondisi tidak lengkap.", $ruleCode);

                    continue;
                }

                $var = $variables->get($varCode);
                if ($var === null) {
                    $add(self::SEVERITY_ERROR, 'unknown_variable', "Rule {$ruleCode} merujuk variabel tidak dikenal '{$varCode}'.", $ruleCode);

                    continue;
                }

                // Variabel nonaktif tidak ikut fuzzifikasi → rule yang
                // merujuknya tidak akan pernah firing (alpha selalu 0).
                if (($var['is_active'] ?? true) === false) {
                    $add(
                        self::SEVERITY_WARNING,
                        'inactive_variable',
                        "Rule {$ruleCode} merujuk variabel nonaktif '{$varCode}' dan tidak akan pernah firing.",
                        $ruleCode,
                    );
                }

                $mf = $functions->first(
                    fn ($f) => $f['variable_code'] === $varCode && $f['code'] === $mfCode
                );
                if ($mf === null) {
                    $add(self::SEVERITY_ERROR, 'unknown_membership', "Rule {$ruleCode} merujuk fuzzy set tidak dikenal '{$varCode}/{$mfCode}'.", $ruleCode);

                    continue;
                }

                $usedVariables[$varCode] = true;
                $signatureParts[] = $varCode.':'.$mfCode;
            }

            sort($signatureParts);
            $signature = implode('|', $signatureParts).'#'.($output['variable_code'] ?? '').'/'.($output['membership_code'] ?? '');

            if (isset($seenSignatures[$signature])) {
                $add(
                    self::SEVERITY_WARNING,
                    'duplicate_rule',
                    "Rule {$ruleCode} identik dengan rule {$seenSignatures[$signature]} (kondisi & output sama).",
                    $ruleCode,
                );
            } else {
                $seenSignatures[$signature] = $ruleCode;
            }
        }

        // --- Variabel tidak terpakai ---
        foreach ($variables as $var) {
            if (($var['role'] ?? 'input') === 'input' && ! isset($usedVariables[$var['code']])) {
                $add(
                    self::SEVERITY_WARNING,
                    'unused_variable',
                    "Variabel input '{$var['code']}' tidak digunakan oleh rule aktif manapun.",
                    null,
                );
            }
        }

        // --- Coverage heuristik: kombinasi fuzzy set antar variabel yang belum tercakup ---
        $coverageIssues = $this->coverageCheck($rules, $variables, $functionsByVar);
        foreach ($coverageIssues as $issue) {
            $add(self::SEVERITY_WARNING, $issue['code'], $issue['message']);
        }

        $hasError = collect($issues)->contains('severity', self::SEVERITY_ERROR);
        $hasWarning = collect($issues)->contains('severity', self::SEVERITY_WARNING);

        return [
            'status' => $hasError ? self::STATUS_INVALID : ($hasWarning ? self::STATUS_WARNING : self::STATUS_VALID),
            'issues' => $issues,
        ];
    }

    /**
     * Heuristik coverage: untuk setiap variabel input, pastikan setiap fuzzy
     * set-nya muncul di minimal satu rule aktif. Tidak membuktikan coverage
     * kombinasi penuh (itu NP-complete), hanya cakupan per himpunan.
     *
     * @return array<int, array{code: string, message: string}>
     */
    private function coverageCheck($rules, $variables, $functionsByVar): array
    {
        $issues = [];
        $coveredSets = [];

        foreach ($rules as $rule) {
            foreach ($rule['conditions'] ?? [] as $condition) {
                $coveredSets[$condition['variable_code']][$condition['membership_code']] = true;
            }
        }

        foreach ($variables as $var) {
            if (($var['role'] ?? 'input') !== 'input') {
                continue;
            }

            foreach ($functionsByVar->get($var['code'], collect()) as $mf) {
                if (! isset($coveredSets[$var['code']][$mf['code']])) {
                    $issues[] = [
                        'code' => 'uncovered_membership_set',
                        'message' => "Fuzzy set '{$var['code']}/{$mf['code']}' tidak muncul pada rule aktif manapun (coverage tidak lengkap).",
                    ];
                }
            }
        }

        return $issues;
    }
}
