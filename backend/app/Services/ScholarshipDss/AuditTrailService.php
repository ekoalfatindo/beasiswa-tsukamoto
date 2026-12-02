<?php

declare(strict_types=1);

namespace App\Services\ScholarshipDss;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * Audit trail untuk seluruh aktivitas DSS. Record bersifat append-only;
 * tidak ada endpoint update/delete.
 */
final class AuditTrailService
{
    public function log(
        string $action,
        ?Model $entity = null,
        ?array $before = null,
        ?array $after = null,
        ?string $reason = null,
    ): AuditLog {
        return AuditLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'entity_type' => $entity ? $entity::class : null,
            'entity_id' => $entity?->getKey(),
            'before_data' => $before,
            'after_data' => $after,
            'reason' => $reason,
            'ip_address' => Request::ip(),
            'created_at' => now(),
        ]);
    }

    /**
     * Helper: catat perubahan model (before = atribut lama, after = baru).
     */
    public function logModelChange(string $action, Model $model, array $before, ?string $reason = null): AuditLog
    {
        return $this->log($action, $model, $before, $model->fresh()?->getAttributes() ?? $model->getAttributes(), $reason);
    }
}
