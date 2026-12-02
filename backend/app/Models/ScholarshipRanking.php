<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScholarshipRanking extends Model
{
    protected $fillable = [
        'assessment_id',
        'application_id',
        'rank',
        'score',
        'status',
        'is_tie',
    ];

    protected function casts(): array
    {
        return [
            'rank' => 'integer',
            'score' => 'float',
            'is_tie' => 'boolean',
        ];
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(ScholarshipAssessment::class, 'assessment_id');
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(ScholarshipApplication::class, 'application_id');
    }
}
