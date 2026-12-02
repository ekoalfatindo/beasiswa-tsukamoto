<?php

declare(strict_types=1);

namespace App\Services\ScholarshipDss;

use App\Models\FuzzyMembershipFunction;
use App\Models\FuzzyRule;
use App\Models\FuzzyVariable;
use App\Models\ScholarshipScheme;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * CRUD variabel fuzzy, membership function, dan rule base.
 */
final class FuzzyConfigService
{
    public function __construct(private readonly AuditTrailService $audit) {}

    // ---------- Variables ----------

    public function createVariable(ScholarshipScheme $scheme, array $data): FuzzyVariable
    {
        $variable = $scheme->variables()->create($data);
        $this->audit->log('fuzzy_variable.created', $variable, null, $variable->getAttributes());

        return $variable;
    }

    public function updateVariable(FuzzyVariable $variable, array $data): FuzzyVariable
    {
        $before = $variable->getAttributes();
        $variable->update($data);
        $this->audit->log('fuzzy_variable.updated', $variable, $before, $variable->fresh()->getAttributes());

        return $variable->fresh();
    }

    public function deleteVariable(FuzzyVariable $variable): void
    {
        $snapshot = $variable->getAttributes();
        DB::transaction(function () use ($variable) {
            // Hapus rule yang memakai variabel ini beserta kondisinya.
            $ruleIds = $variable->conditions()->pluck('fuzzy_rule_id')->unique();
            FuzzyRule::whereIn('id', $ruleIds)->delete();
            $variable->delete();
        });
        $this->audit->log('fuzzy_variable.deleted', $variable, $snapshot, null);
    }

    // ---------- Membership functions ----------

    public function createMembershipFunction(FuzzyVariable $variable, array $data): FuzzyMembershipFunction
    {
        $mf = $variable->membershipFunctions()->create($data);
        $this->audit->log('membership_function.created', $mf, null, $mf->getAttributes());

        return $mf;
    }

    public function updateMembershipFunction(FuzzyMembershipFunction $mf, array $data): FuzzyMembershipFunction
    {
        $before = $mf->getAttributes();
        $mf->update($data);
        $this->audit->log('membership_function.updated', $mf, $before, $mf->fresh()->getAttributes());

        return $mf->fresh();
    }

    public function deleteMembershipFunction(FuzzyMembershipFunction $mf): void
    {
        $snapshot = $mf->getAttributes();
        DB::transaction(function () use ($mf) {
            // Rule yang memakai MF ini (sebagai kondisi atau output) ikut dihapus.
            $ruleIds = $mf->rules()->pluck('id')
                ->merge($mf->conditions()->pluck('fuzzy_rule_id'))
                ->unique();
            FuzzyRule::whereIn('id', $ruleIds)->delete();
            $mf->delete();
        });
        $this->audit->log('membership_function.deleted', $mf, $snapshot, null);
    }

    // ---------- Rules ----------

    /**
     * Buat rule dengan conditions.
     *
     * @param  array{code: string, name?: string, description?: string, operator?: string,
     *               output_variable_code: string, output_membership_code: string,
     *               priority?: int, is_active?: bool,
     *               conditions: array<int, array{variable_code: string, membership_code: string}>}  $data
     */
    public function createRule(ScholarshipScheme $scheme, array $data): FuzzyRule
    {
        return DB::transaction(function () use ($scheme, $data) {
            $outputMf = $this->resolveOutputMembershipFunction($scheme, $data);

            $rule = $scheme->rules()->create([
                'code' => $data['code'],
                'name' => $data['name'] ?? $data['code'],
                'description' => $data['description'] ?? null,
                'operator' => strtoupper($data['operator'] ?? 'AND'),
                'output_membership_function_id' => $outputMf->id,
                'priority' => $data['priority'] ?? 0,
                'is_active' => $data['is_active'] ?? true,
                'version' => 1,
                'created_by' => auth()->id(),
                'updated_by' => auth()->id(),
            ]);

            $this->syncConditions($rule, $scheme, $data['conditions'] ?? []);
            $this->audit->log('fuzzy_rule.created', $rule, null, $this->ruleSnapshot($rule->fresh('conditions')));

            return $rule->fresh('conditions');
        });
    }

    public function updateRule(FuzzyRule $rule, array $data): FuzzyRule
    {
        return DB::transaction(function () use ($rule, $data) {
            $before = $this->ruleSnapshot($rule->load('conditions'));

            $attributes = [
                'name' => $data['name'] ?? $rule->name,
                'description' => $data['description'] ?? $rule->description,
                'operator' => strtoupper($data['operator'] ?? $rule->operator),
                'priority' => $data['priority'] ?? $rule->priority,
                'is_active' => $data['is_active'] ?? $rule->is_active,
                'updated_by' => auth()->id(),
            ];

            if (isset($data['output_variable_code'], $data['output_membership_code'])) {
                $attributes['output_membership_function_id'] =
                    $this->resolveOutputMembershipFunction($rule->scheme, $data)->id;
            }

            $rule->update($attributes);

            if (array_key_exists('conditions', $data)) {
                $rule->conditions()->delete();
                $this->syncConditions($rule, $rule->scheme, $data['conditions']);
            }

            $this->audit->log('fuzzy_rule.updated', $rule, $before, $this->ruleSnapshot($rule->fresh('conditions')));

            return $rule->fresh('conditions');
        });
    }

    public function toggleRule(FuzzyRule $rule): FuzzyRule
    {
        $before = $rule->getAttributes();
        $rule->update(['is_active' => ! $rule->is_active, 'updated_by' => auth()->id()]);
        $this->audit->log('fuzzy_rule.toggled', $rule, $before, $rule->fresh()->getAttributes());

        return $rule->fresh();
    }

    public function deleteRule(FuzzyRule $rule): void
    {
        $snapshot = $this->ruleSnapshot($rule->load('conditions'));
        $rule->delete();
        $this->audit->log('fuzzy_rule.deleted', $rule, $snapshot, null);
    }

    private function syncConditions(FuzzyRule $rule, ScholarshipScheme $scheme, array $conditions): void
    {
        $order = 0;
        foreach ($conditions as $condition) {
            $variable = $scheme->variables()
                ->where('code', $condition['variable_code'])
                ->firstOrFail();

            $mf = $variable->membershipFunctions()
                ->where('code', $condition['membership_code'])
                ->firstOrFail();

            $rule->conditions()->create([
                'fuzzy_variable_id' => $variable->id,
                'fuzzy_membership_function_id' => $mf->id,
                'sort_order' => $order++,
            ]);
        }
    }

    private function resolveOutputMembershipFunction(ScholarshipScheme $scheme, array $data): FuzzyMembershipFunction
    {
        $variable = $scheme->variables()
            ->where('code', $data['output_variable_code'])
            ->where('role', 'output')
            ->first();

        if ($variable === null) {
            throw ValidationException::withMessages([
                'output_variable_code' => "Variabel output '{$data['output_variable_code']}' tidak ditemukan.",
            ]);
        }

        $mf = $variable->membershipFunctions()
            ->where('code', $data['output_membership_code'])
            ->first();

        if ($mf === null) {
            throw ValidationException::withMessages([
                'output_membership_code' => "Fuzzy set output '{$data['output_membership_code']}' tidak ditemukan.",
            ]);
        }

        return $mf;
    }

    private function ruleSnapshot(FuzzyRule $rule): array
    {
        return [
            'code' => $rule->code,
            'name' => $rule->name,
            'operator' => $rule->operator,
            'is_active' => $rule->is_active,
            'output_membership_function_id' => $rule->output_membership_function_id,
            'conditions' => $rule->conditions->map(fn ($c) => [
                'variable' => $c->variable?->code,
                'membership' => $c->membershipFunction?->code,
            ])->all(),
        ];
    }
}
