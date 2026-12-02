<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FuzzyVariable extends Model
{
    protected $fillable = [
        'scheme_id',
        'criteria_id',
        'code',
        'name',
        'description',
        'role',
        'data_type',
        'domain_min',
        'domain_max',
        'unit',
        'normalization',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'domain_min' => 'float',
            'domain_max' => 'float',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(ScholarshipScheme::class, 'scheme_id');
    }

    public function criterion(): BelongsTo
    {
        return $this->belongsTo(ScholarshipCriterion::class, 'criteria_id');
    }

    public function membershipFunctions(): HasMany
    {
        return $this->hasMany(FuzzyMembershipFunction::class)->orderBy('sort_order');
    }

    public function conditions(): HasMany
    {
        return $this->hasMany(FuzzyRuleCondition::class);
    }

    public function isOutput(): bool
    {
        return $this->role === 'output';
    }
}
