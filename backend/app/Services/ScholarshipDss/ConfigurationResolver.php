<?php

declare(strict_types=1);

namespace App\Services\ScholarshipDss;

use App\Models\FuzzyMembershipFunction;
use App\Models\FuzzyRule;
use App\Models\FuzzyVariable;
use App\Models\ScholarshipScheme;
use App\Services\ScholarshipDss\FuzzyEngine\RuleValidationService;

/**
 * Mengubah konfigurasi fuzzy (model Eloquent atau snapshot JSON) menjadi
 * format netral yang dipakai FuzzyEngine, sehingga engine tidak bergantung
 * pada Eloquent dan dapat diuji secara unit.
 */
final class ConfigurationResolver
{
    /**
     * Bangun snapshot konfigurasi lengkap dari state skema saat ini.
     * Snapshot inilah yang disimpan pada scholarship_scheme_versions dan
     * direferensikan oleh official assessment.
     */
    public function snapshotFromScheme(ScholarshipScheme $scheme): array
    {
        $scheme->loadMissing([
            'criteria',
            'variables.membershipFunctions',
            'rules.conditions.variable',
            'rules.conditions.membershipFunction.variable',
            'rules.outputMembershipFunction.variable',
            'quotas',
        ]);

        return [
            'scheme' => [
                'id' => $scheme->id,
                'code' => $scheme->code,
                'name' => $scheme->name,
                'academic_year' => $scheme->academic_year,
                'quota' => $scheme->quota,
                'reserve_count' => $scheme->reserve_count,
                'requires_verification' => $scheme->requires_verification,
                'eligibility' => $scheme->eligibility,
                'ranking_policy' => $scheme->ranking_policy,
                'tie_breaker_policy' => $scheme->tie_breaker_policy,
            ],
            'criteria' => $scheme->criteria->map(fn ($c) => [
                'id' => $c->id,
                'code' => $c->code,
                'name' => $c->name,
                'data_type' => $c->data_type,
                'unit' => $c->unit,
                'min_value' => $c->min_value,
                'max_value' => $c->max_value,
                'input_type' => $c->input_type,
                'is_required' => $c->is_required,
                'is_active' => $c->is_active,
                'sort_order' => $c->sort_order,
                'source' => $c->source,
                'requires_document' => $c->requires_document,
                'is_fuzzy_input' => $c->is_fuzzy_input,
                'is_eligibility_filter' => $c->is_eligibility_filter,
                'visible_to_student' => $c->visible_to_student,
                'category_options' => $c->category_options,
            ])->values()->all(),
            'variables' => $scheme->variables->map(fn (FuzzyVariable $v) => [
                'id' => $v->id,
                'code' => $v->code,
                'name' => $v->name,
                'role' => $v->role,
                'data_type' => $v->data_type,
                'domain_min' => $v->domain_min,
                'domain_max' => $v->domain_max,
                'unit' => $v->unit,
                'normalization' => $v->normalization,
                'criteria_id' => $v->criteria_id,
                'is_active' => $v->is_active,
                'sort_order' => $v->sort_order,
                'membership_functions' => $v->membershipFunctions->map(fn (FuzzyMembershipFunction $mf) => [
                    'id' => $mf->id,
                    'code' => $mf->code,
                    'label' => $mf->label,
                    'type' => $mf->type,
                    'parameters' => $mf->parameters,
                    'sort_order' => $mf->sort_order,
                ])->values()->all(),
            ])->values()->all(),
            'rules' => $scheme->rules->map(fn (FuzzyRule $r) => [
                'id' => $r->id,
                'code' => $r->code,
                'name' => $r->name,
                'operator' => $r->operator,
                'priority' => $r->priority,
                'is_active' => $r->is_active,
                'output' => $this->resolveRuleOutput($r),
                'conditions' => $r->conditions->map(fn ($c) => [
                    'variable_code' => $c->variable?->code,
                    'membership_code' => $c->membershipFunction?->code,
                ])->filter(fn ($c) => $c['variable_code'] !== null && $c['membership_code'] !== null)
                    ->values()->all(),
            ])->values()->all(),
            'quotas' => $scheme->quotas->map(fn ($q) => [
                'id' => $q->id,
                'scope' => $q->scope,
                'scope_value' => $q->scope_value,
                'quota' => $q->quota,
            ])->values()->all(),
        ];
    }

    /**
     * Konfigurasi engine dari snapshot array (versi terkunci).
     *
     * @return array{variables: array, membership_functions: array, rules: array}
     */
    public function engineConfigFromSnapshot(array $snapshot): array
    {
        $variables = [];
        $membershipFunctions = [];

        foreach ($snapshot['variables'] ?? [] as $variable) {
            $variables[] = [
                'code' => $variable['code'],
                'name' => $variable['name'],
                'role' => $variable['role'] ?? 'input',
                'data_type' => $variable['data_type'] ?? 'decimal',
                'domain_min' => $variable['domain_min'] ?? null,
                'domain_max' => $variable['domain_max'] ?? null,
                'unit' => $variable['unit'] ?? null,
                'normalization' => $variable['normalization'] ?? null,
                'criteria_id' => $variable['criteria_id'] ?? null,
                'is_active' => $variable['is_active'] ?? true,
            ];

            foreach ($variable['membership_functions'] ?? [] as $mf) {
                $membershipFunctions[] = [
                    'id' => $mf['id'] ?? null,
                    'variable_code' => $variable['code'],
                    'variable_id' => $variable['id'] ?? null,
                    'code' => $mf['code'],
                    'label' => $mf['label'] ?? $mf['code'],
                    'type' => $mf['type'],
                    'parameters' => $mf['parameters'] ?? [],
                ];
            }
        }

        $rules = [];
        foreach ($snapshot['rules'] ?? [] as $rule) {
            $rules[] = [
                'code' => $rule['code'],
                'name' => $rule['name'] ?? $rule['code'],
                'operator' => $rule['operator'] ?? 'AND',
                'is_active' => $rule['is_active'] ?? true,
                'priority' => $rule['priority'] ?? 0,
                'output' => $rule['output'] ?? null,
                'conditions' => $rule['conditions'] ?? [],
            ];
        }

        return [
            'variables' => $variables,
            'membership_functions' => $membershipFunctions,
            'rules' => $rules,
        ];
    }

    /**
     * Konfigurasi engine langsung dari state live skema (untuk simulasi).
     *
     * @return array{variables: array, membership_functions: array, rules: array}
     */
    public function engineConfigFromScheme(ScholarshipScheme $scheme): array
    {
        return $this->engineConfigFromSnapshot($this->snapshotFromScheme($scheme));
    }

    /**
     * Validasi konfigurasi live skema.
     *
     * @return array{status: string, issues: array}
     */
    public function validateScheme(ScholarshipScheme $scheme): array
    {
        $config = $this->engineConfigFromScheme($scheme);

        return app(RuleValidationService::class)->validate($config);
    }

    /**
     * Checksum snapshot untuk deteksi perubahan konfigurasi.
     */
    public static function checksum(array $snapshot): string
    {
        return hash('sha256', json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function resolveRuleOutput(FuzzyRule $rule): ?array
    {
        $mf = $rule->outputMembershipFunction;
        $variable = $mf?->variable;

        if ($mf === null || $variable === null) {
            return null;
        }

        return [
            'variable_code' => $variable->code,
            'membership_code' => $mf->code,
        ];
    }
}
