<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScholarshipCriterion extends Model
{
    protected $fillable = [
        'scheme_id',
        'code',
        'name',
        'description',
        'data_type',
        'unit',
        'min_value',
        'max_value',
        'input_type',
        'is_required',
        'is_active',
        'sort_order',
        'source',
        'validation_rules',
        'requires_document',
        'is_fuzzy_input',
        'is_eligibility_filter',
        'visible_to_student',
        'category_options',
    ];

    protected function casts(): array
    {
        return [
            'min_value' => 'float',
            'max_value' => 'float',
            'is_required' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'validation_rules' => 'array',
            'requires_document' => 'boolean',
            'is_fuzzy_input' => 'boolean',
            'is_eligibility_filter' => 'boolean',
            'visible_to_student' => 'boolean',
            'category_options' => 'array',
        ];
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(ScholarshipScheme::class, 'scheme_id');
    }

    public function values(): HasMany
    {
        return $this->hasMany(ScholarshipApplicationValue::class, 'criteria_id');
    }

    public function isNumeric(): bool
    {
        return in_array($this->data_type, ['decimal', 'integer', 'currency'], true);
    }
}
