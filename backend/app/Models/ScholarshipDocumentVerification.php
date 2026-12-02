<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DocumentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScholarshipDocumentVerification extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'document_id',
        'status',
        'notes',
        'verified_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => DocumentStatus::class,
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(ScholarshipDocument::class, 'document_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
