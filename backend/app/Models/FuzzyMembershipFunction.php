<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FuzzyMembershipFunction extends Model
{
    protected $fillable = [
        'fuzzy_variable_id',
        'code',
        'label',
        'type',
        'parameters',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'parameters' => 'array',
            'sort_order' => 'integer',
        ];
    }

    public function variable(): BelongsTo
    {
        return $this->belongsTo(FuzzyVariable::class, 'fuzzy_variable_id');
    }

    public function rules(): HasMany
    {
        return $this->hasMany(FuzzyRule::class, 'output_membership_function_id');
    }

    public function conditions(): HasMany
    {
        return $this->hasMany(FuzzyRuleCondition::class, 'fuzzy_membership_function_id');
    }
}
