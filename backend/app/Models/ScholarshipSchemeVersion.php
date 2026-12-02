<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScholarshipSchemeVersion extends Model
{
    protected $fillable = [
        'scheme_id',
        'version',
        'status',
        'configuration',
        'checksum',
        'notes',
        'approved_by',
        'approved_at',
        'locked_at',
    ];

    protected function casts(): array
    {
        return [
            'configuration' => 'array',
            'approved_at' => 'datetime',
            'locked_at' => 'datetime',
        ];
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(ScholarshipScheme::class, 'scheme_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
