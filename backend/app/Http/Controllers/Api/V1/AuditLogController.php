<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Models\AuditLog;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = AuditLog::query()->with('user:id,name')->orderByDesc('id');

        if ($request->filled('entity_type')) {
            $query->where('entity_type', 'like', '%'.$request->query('entity_type').'%');
        }
        if ($request->filled('action')) {
            $query->where('action', $request->query('action'));
        }
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->query('user_id'));
        }

        return ApiResponse::paginated($query->paginate($this->perPage($request)), AuditLogResource::class);
    }
}
