<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\User\ResetAllUserPasswordDefaultRequest;
use App\Http\Requests\User\ResetUserPasswordDefaultRequest;
use App\Http\Requests\User\ResetUserPasswordRequest;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\UserService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends ApiController
{
    public function __construct(private readonly UserService $service) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', User::class);

        $query = User::query()->with('roles.permissions');

        $search = trim((string) $request->query('q', ''));

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($builder) use ($like): void {
                $builder->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like);
            });
        }

        $paginator = $query->latest('id')->paginate($this->perPage($request));

        return ApiResponse::paginated($paginator, UserResource::class);
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = $this->service->create($request->validated());

        return ApiResponse::success(
            UserResource::make($user),
            'Pengguna berhasil ditambahkan.',
            201,
        );
    }

    public function show(User $user): JsonResponse
    {
        $this->authorize('view', $user);

        return ApiResponse::success(
            UserResource::make($user->load('roles.permissions')),
            'Detail pengguna berhasil diambil.',
        );
    }

    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        $user = $this->service->update($user, $request->validated());

        return ApiResponse::success(
            UserResource::make($user),
            'Pengguna berhasil diperbarui.',
        );
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        $this->authorize('delete', $user);

        $this->service->delete($user, $request->user());

        return ApiResponse::success(null, 'Pengguna berhasil dihapus.');
    }

    public function resetPassword(ResetUserPasswordRequest $request, User $user): JsonResponse
    {
        $actor = $request->user();

        $this->service->resetPassword($user, $actor, (string) $request->validated('password'));

        $message = $user->is($actor)
            ? 'Kata sandi Anda berhasil diperbarui.'
            : "Kata sandi {$user->name} berhasil direset. Pengguna perlu masuk kembali.";

        return ApiResponse::success([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
        ], $message);
    }

    /**
     * Reset satu akun ke kata sandi default (Password123) dan wajibkan
     * penggantian kata sandi pada login berikutnya.
     */
    public function resetDefault(ResetUserPasswordDefaultRequest $request, User $user): JsonResponse
    {
        $actor = $request->user();

        $this->service->resetToDefault($user, $actor);

        $message = $user->is($actor)
            ? 'Kata sandi Anda direset ke kata sandi default. Anda wajib menggantinya sekarang.'
            : "Kata sandi {$user->name} direset ke kata sandi default. Pengguna wajib menggantinya saat login.";

        return ApiResponse::success([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'must_change_password' => true,
        ], $message);
    }

    /**
     * Reset massal seluruh akun (kecuali akun pelaku) ke kata sandi default.
     */
    public function resetDefaultAll(ResetAllUserPasswordDefaultRequest $request): JsonResponse
    {
        $actor = $request->user();
        $count = $this->service->resetAllToDefault($actor);

        return ApiResponse::success([
            'accounts_reset' => $count,
            'excluded_account' => $actor->email,
        ], "{$count} akun berhasil direset ke kata sandi default dan wajib mengganti kata sandi saat login.");
    }
}
