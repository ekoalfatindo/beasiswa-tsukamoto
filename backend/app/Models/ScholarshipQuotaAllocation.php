<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScholarshipQuotaAllocation extends Model
{
    protected $fillable = [
        'assessment_id',
        'application_id',
        'scholarship_quota_id',
        'scope_detail',
        'status',
        'allocated_at',
    ];

    protected function casts(): array
    {
        return [
            'scope_detail' => 'array',
            'allocated_at' => 'datetime',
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

    public function quota(): BelongsTo
    {
        return $this->belongsTo(ScholarshipQuota::class, 'scholarship_quota_id');
    }
}
