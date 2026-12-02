<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AssessmentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScholarshipAssessment extends Model
{
    protected $fillable = [
        'scheme_id',
        'scheme_version_id',
        'version',
        'status',
        'configuration_snapshot',
        'input_snapshot',
        'quota',
        'ranking_policy',
        'candidate_count',
        'summary',
        'started_at',
        'completed_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => AssessmentStatus::class,
            'configuration_snapshot' => 'array',
            'input_snapshot' => 'array',
            'ranking_policy' => 'array',
            'summary' => 'array',
            'quota' => 'integer',
            'version' => 'integer',
            'candidate_count' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(ScholarshipScheme::class, 'scheme_id');
    }

    public function schemeVersion(): BelongsTo
    {
        return $this->belongsTo(ScholarshipSchemeVersion::class, 'scheme_version_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function results(): HasMany
    {
        return $this->hasMany(ScholarshipAssessmentResult::class, 'assessment_id');
    }

    public function rankings(): HasMany
    {
        return $this->hasMany(ScholarshipRanking::class, 'assessment_id');
    }

    public function quotaAllocations(): HasMany
    {
        return $this->hasMany(ScholarshipQuotaAllocation::class, 'assessment_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(CommitteeReview::class, 'assessment_id');
    }

    public function decisions(): HasMany
    {
        return $this->hasMany(CommitteeDecision::class, 'assessment_id');
    }
}
