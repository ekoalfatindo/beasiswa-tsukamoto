<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FuzzyRuleCondition extends Model
{
    protected $fillable = [
        'fuzzy_rule_id',
        'fuzzy_variable_id',
        'fuzzy_membership_function_id',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(FuzzyRule::class, 'fuzzy_rule_id');
    }

    public function variable(): BelongsTo
    {
        return $this->belongsTo(FuzzyVariable::class, 'fuzzy_variable_id');
    }

    public function membershipFunction(): BelongsTo
    {
        return $this->belongsTo(FuzzyMembershipFunction::class, 'fuzzy_membership_function_id');
    }
}
