<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ApplicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ScholarshipApplication extends Model
{
    protected $fillable = [
        'scheme_id',
        'mahasiswa_id',
        'application_number',
        'status',
        'submitted_at',
        'verified_by',
        'verified_at',
        'verification_notes',
        'eligibility_notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(ScholarshipScheme::class, 'scheme_id');
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function values(): HasMany
    {
        return $this->hasMany(ScholarshipApplicationValue::class, 'application_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ScholarshipDocument::class, 'application_id');
    }

    public function assessmentResult(): HasOne
    {
        return $this->hasOne(ScholarshipAssessmentResult::class, 'application_id')->latestOfMany();
    }

    /**
     * Peringkat resmi terbaru untuk aplikasi ini (bila sudah pernah dinilai).
     */
    public function ranking(): HasOne
    {
        return $this->hasOne(ScholarshipRanking::class, 'application_id')->latestOfMany();
    }

    public function latestDecision(): HasOne
    {
        return $this->hasOne(CommitteeDecision::class, 'application_id')->latestOfMany();
    }

    public function decisions(): HasMany
    {
        return $this->hasMany(CommitteeDecision::class, 'application_id');
    }
}
