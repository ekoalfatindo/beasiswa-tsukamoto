<?php

declare(strict_types=1);

namespace App\Services\ScholarshipDss;

use App\Models\ScholarshipCriterion;
use App\Models\ScholarshipScheme;
use Illuminate\Support\Facades\DB;

final class CriteriaService
{
    public function __construct(private readonly AuditTrailService $audit) {}

    public function create(ScholarshipScheme $scheme, array $data): ScholarshipCriterion
    {
        $criterion = $scheme->criteria()->create($data);
        $this->audit->log('criterion.created', $criterion, null, $criterion->getAttributes());

        return $criterion;
    }

    public function update(ScholarshipCriterion $criterion, array $data): ScholarshipCriterion
    {
        $before = $criterion->getAttributes();
        $criterion->update($data);
        $this->audit->log('criterion.updated', $criterion, $before, $criterion->fresh()->getAttributes());

        return $criterion->fresh();
    }

    public function delete(ScholarshipCriterion $criterion): void
    {
        $snapshot = $criterion->getAttributes();
        DB::transaction(function () use ($criterion) {
            // Hapus variabel fuzzy yang terhubung agar tidak yatim.
            $criterion->scheme?->variables()->where('criteria_id', $criterion->id)->delete();
            $criterion->delete();
        });
        $this->audit->log('criterion.deleted', $criterion, $snapshot, null);
    }

    /**
     * Salin kriteria dari skema lain (dipakai preset/template).
     */
    public function duplicateFrom(ScholarshipCriterion $source, ScholarshipScheme $target): ScholarshipCriterion
    {
        $data = $source->only([
            'code', 'name', 'description', 'data_type', 'unit', 'min_value', 'max_value',
            'input_type', 'is_required', 'is_active', 'sort_order', 'source',
            'validation_rules', 'requires_document', 'is_fuzzy_input',
            'is_eligibility_filter', 'visible_to_student', 'category_options',
        ]);

        return $target->criteria()->create($data);
    }
}
