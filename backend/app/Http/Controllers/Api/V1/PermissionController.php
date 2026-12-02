<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\PermissionResource;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Spatie\Permission\Models\Permission;

class PermissionController extends ApiController
{
    public function index(): JsonResponse
    {
        $permissions = Permission::query()->orderBy('name')->get();

        return ApiResponse::success(
            PermissionResource::collection($permissions)->resolve(),
            'Daftar permission berhasil diambil.',
        );
    }
}
