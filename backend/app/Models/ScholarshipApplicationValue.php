<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScholarshipApplicationValue extends Model
{
    protected $fillable = [
        'application_id',
        'criteria_id',
        'value_numeric',
        'value_text',
        'value_category',
    ];

    protected function casts(): array
    {
        return [
            'value_numeric' => 'float',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(ScholarshipApplication::class, 'application_id');
    }

    public function criterion(): BelongsTo
    {
        return $this->belongsTo(ScholarshipCriterion::class, 'criteria_id');
    }
}
