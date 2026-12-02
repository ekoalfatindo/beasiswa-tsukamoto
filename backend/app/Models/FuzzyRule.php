<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FuzzyRule extends Model
{
    protected $fillable = [
        'scheme_id',
        'code',
        'name',
        'description',
        'operator',
        'output_membership_function_id',
        'priority',
        'is_active',
        'version',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'priority' => 'integer',
            'version' => 'integer',
        ];
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(ScholarshipScheme::class, 'scheme_id');
    }

    public function outputMembershipFunction(): BelongsTo
    {
        return $this->belongsTo(FuzzyMembershipFunction::class, 'output_membership_function_id');
    }

    public function conditions(): HasMany
    {
        return $this->hasMany(FuzzyRuleCondition::class)->orderBy('sort_order');
    }
}
