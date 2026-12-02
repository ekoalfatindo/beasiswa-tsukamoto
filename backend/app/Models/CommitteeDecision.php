<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommitteeDecision extends Model
{
    protected $fillable = [
        'assessment_id',
        'application_id',
        'system_status',
        'final_status',
        'reason',
        'notes',
        'decided_by',
        'decided_at',
        'before_score',
        'before_rank',
        'after_rank',
    ];

    protected function casts(): array
    {
        return [
            'decided_at' => 'datetime',
            'before_score' => 'float',
            'before_rank' => 'integer',
            'after_rank' => 'integer',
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

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
