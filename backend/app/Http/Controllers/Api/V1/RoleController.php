<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Role\StoreRoleRequest;
use App\Http\Requests\Role\UpdateRoleRequest;
use App\Http\Resources\RoleResource;
use App\Services\RoleService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Spatie\Permission\Models\Role;

class RoleController extends ApiController
{
    public function __construct(private readonly RoleService $service) {}

    public function index(): JsonResponse
    {
        $this->authorize('viewAny', Role::class);

        $roles = Role::query()
            ->with('permissions')
            ->orderBy('name')
            ->get();

        $roles->each(fn (Role $role) => $this->service->withUserCount($role));

        return ApiResponse::success(
            RoleResource::collection($roles)->resolve(),
            'Daftar role berhasil diambil.',
        );
    }

    public function store(StoreRoleRequest $request): JsonResponse
    {
        $role = $this->service->create($request->validated());

        return ApiResponse::success(
            RoleResource::make($role),
            'Role berhasil ditambahkan.',
            201,
        );
    }

    public function show(Role $role): JsonResponse
    {
        $this->authorize('view', $role);

        return ApiResponse::success(
            RoleResource::make($this->service->withUserCount($role->load('permissions'))),
            'Detail role berhasil diambil.',
        );
    }

    public function update(UpdateRoleRequest $request, Role $role): JsonResponse
    {
        $role = $this->service->update($role, $request->validated());

        return ApiResponse::success(
            RoleResource::make($role),
            'Role berhasil diperbarui.',
        );
    }

    public function destroy(Role $role): JsonResponse
    {
        $this->authorize('delete', $role);

        $this->service->delete($role);

        return ApiResponse::success(null, 'Role berhasil dihapus.');
    }
}
