<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Services\ScholarshipDss\AuditTrailService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserService
{
    /**
     * Kata sandi default untuk reset oleh administrator. Nilai ini sengaja
     * tidak pernah dikirim balik ke klien, hanya dipakai untuk hashing.
     */
    public const DEFAULT_PASSWORD = 'Password123';

    public function __construct(private readonly AuditTrailService $audit) {}

    public function create(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);

            $user->syncRoles($data['roles']);

            return $user->load('roles.permissions');
        });
    }

    public function update(User $user, array $data): User
    {
        return DB::transaction(function () use ($user, $data): User {
            $this->ensureAdminRoleRetained($user, $data['roles']);

            $attributes = [
                'name' => $data['name'],
                'email' => $data['email'],
            ];

            if (! empty($data['password'])) {
                $attributes['password'] = $data['password'];
            }

            $user->update($attributes);
            $user->syncRoles($data['roles']);

            return $user->fresh()->load('roles.permissions');
        });
    }

    public function delete(User $target, User $actor): void
    {
        if ($target->is($actor)) {
            throw ValidationException::withMessages([
                'user' => ['Anda tidak dapat menghapus akun sendiri.'],
            ]);
        }

        if ($this->isLastAdmin($target)) {
            throw ValidationException::withMessages([
                'user' => ['Admin terakhir tidak dapat dihapus.'],
            ]);
        }

        DB::transaction(function () use ($target): void {
            $target->tokens()->delete();
            $target->syncRoles([]);
            $target->delete();
        });
    }

    public function resetPassword(User $target, User $actor, string $password): void
    {
        $isSelf = $target->is($actor);

        DB::transaction(function () use ($target, $actor, $password, $isSelf): void {
            // Cast 'hashed' pada model memastikan kata sandi tidak pernah
            // tersimpan dalam bentuk plaintext.
            $target->forceFill(['password' => $password])->save();

            if (! $isSelf) {
                $target->tokens()->delete();
            }

            $this->audit->log('user.password_reset', $target, null, [
                'email' => $target->email,
                'reset_by' => $actor->id,
                'sessions_revoked' => ! $isSelf,
            ]);
        });
    }

    /**
     * Reset satu akun ke kata sandi default dan wajibkan ganti kata sandi
     * pada login berikutnya. Sesi target dicabut agar kata sandi default
     * tidak dapat terus dipakai pada sesi yang sudah berjalan.
     */
    public function resetToDefault(User $target, User $actor): void
    {
        $isSelf = $target->is($actor);

        DB::transaction(function () use ($target, $actor, $isSelf): void {
            $target->forceFill([
                'password' => self::DEFAULT_PASSWORD,
                'must_change_password' => true,
            ])->save();

            if (! $isSelf) {
                $target->tokens()->delete();
            }

            $this->audit->log('user.password_reset_default', $target, null, [
                'email' => $target->email,
                'reset_by' => $actor->id,
                'sessions_revoked' => ! $isSelf,
                'must_change_password' => true,
            ]);
        });
    }

    /**
     * Reset seluruh akun (kecuali akun pelaku) ke kata sandi default dalam
     * satu transaksi. Akun pelaku dikecualikan agar administrator yang
     * menjalankan aksi tidak kehilangan akses ke aplikasi.
     *
     * @return int jumlah akun yang direset
     */
    public function resetAllToDefault(User $actor): int
    {
        return DB::transaction(function () use ($actor): int {
            $targets = User::query()
                ->whereKeyNot($actor->getKey())
                ->get();

            foreach ($targets as $target) {
                $target->forceFill([
                    'password' => self::DEFAULT_PASSWORD,
                    'must_change_password' => true,
                ])->save();

                $target->tokens()->delete();
            }

            $this->audit->log('user.password_reset_default_bulk', $actor, null, [
                'reset_by' => $actor->id,
                'accounts_reset' => $targets->count(),
                'excluded_account' => $actor->email,
            ]);

            return $targets->count();
        });
    }

    private function ensureAdminRoleRetained(User $user, array $roles): void
    {
        if (! $user->hasRole('Admin')) {
            return;
        }

        if (in_array('Admin', $roles, true)) {
            return;
        }

        if ($this->isLastAdmin($user)) {
            throw ValidationException::withMessages([
                'roles' => ['Admin terakhir harus tetap memiliki role Admin.'],
            ]);
        }
    }

    private function isLastAdmin(User $user): bool
    {
        return $user->hasRole('Admin')
            && User::role('Admin')->count() <= 1;
    }
}
