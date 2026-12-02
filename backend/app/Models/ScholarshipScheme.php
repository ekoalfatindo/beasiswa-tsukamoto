<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SchemeStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ScholarshipScheme extends Model
{
    protected $fillable = [
        'code',
        'name',
        'description',
        'academic_year',
        'period_start',
        'period_end',
        'registration_start',
        'registration_end',
        'quota',
        'reserve_count',
        'requires_verification',
        'status',
        'eligibility',
        'requirements',
        'ranking_policy',
        'tie_breaker_policy',
        'current_version',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => SchemeStatus::class,
            'period_start' => 'date',
            'period_end' => 'date',
            'registration_start' => 'date',
            'registration_end' => 'date',
            'quota' => 'integer',
            'reserve_count' => 'integer',
            'requires_verification' => 'boolean',
            'eligibility' => 'array',
            'ranking_policy' => 'array',
            'tie_breaker_policy' => 'array',
        ];
    }

    public function versions(): HasMany
    {
        return $this->hasMany(ScholarshipSchemeVersion::class, 'scheme_id');
    }

    public function approvedVersion(): HasOne
    {
        return $this->hasOne(ScholarshipSchemeVersion::class, 'scheme_id')
            ->whereIn('status', ['approved', 'locked'])
            ->latestOfMany();
    }

    public function criteria(): HasMany
    {
        return $this->hasMany(ScholarshipCriterion::class, 'scheme_id')->orderBy('sort_order');
    }

    public function variables(): HasMany
    {
        return $this->hasMany(FuzzyVariable::class, 'scheme_id')->orderBy('sort_order');
    }

    public function inputVariables(): HasMany
    {
        return $this->variables()->where('role', 'input');
    }

    public function outputVariables(): HasMany
    {
        return $this->variables()->where('role', 'output');
    }

    public function rules(): HasMany
    {
        return $this->hasMany(FuzzyRule::class, 'scheme_id')->orderBy('priority');
    }

    public function quotas(): HasMany
    {
        return $this->hasMany(ScholarshipQuota::class, 'scheme_id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(ScholarshipApplication::class, 'scheme_id');
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(ScholarshipAssessment::class, 'scheme_id');
    }

    public function simulations(): HasMany
    {
        return $this->hasMany(FuzzySimulation::class, 'scheme_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
