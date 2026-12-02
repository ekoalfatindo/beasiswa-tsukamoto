<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FuzzySimulation extends Model
{
    protected $fillable = [
        'scheme_id',
        'scheme_version_id',
        'name',
        'parameters',
        'configuration_snapshot',
        'quota',
        'candidate_count',
        'summary',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'parameters' => 'array',
            'configuration_snapshot' => 'array',
            'summary' => 'array',
            'quota' => 'integer',
            'candidate_count' => 'integer',
        ];
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(ScholarshipScheme::class, 'scheme_id');
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(ScholarshipSchemeVersion::class, 'scheme_version_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function results(): HasMany
    {
        return $this->hasMany(FuzzySimulationResult::class, 'simulation_id');
    }
}
