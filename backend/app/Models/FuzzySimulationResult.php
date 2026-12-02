<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FuzzySimulationResult extends Model
{
    protected $fillable = [
        'simulation_id',
        'application_id',
        'mahasiswa_id',
        'score',
        'rank',
        'status',
        'detail',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'float',
            'rank' => 'integer',
            'detail' => 'array',
        ];
    }

    public function simulation(): BelongsTo
    {
        return $this->belongsTo(FuzzySimulation::class, 'simulation_id');
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(ScholarshipApplication::class, 'application_id');
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }
}
