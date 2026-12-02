<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\ScholarshipDss\AuditTrailService;
use App\Support\ApiResponse;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends ApiController
{
    public function __construct(private readonly AuditTrailService $audit) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();

        $user = User::query()->where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Email atau password salah.'],
            ]);
        }

        $expiresAt = now()->addMinutes((int) config('sanctum.expiration', 1440));
        $token = $user->createToken('spa', ['*'], $expiresAt);

        $user->load(['roles.permissions', 'mahasiswa:id,nama,nim']);

        return ApiResponse::success([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt->toIso8601String(),
            'user' => UserResource::make($user)->resolve(),
        ], 'Login berhasil.');
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load(['roles.permissions', 'mahasiswa:id,nama,nim']);

        return ApiResponse::success(UserResource::make($user));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return ApiResponse::success(null, 'Logout berhasil.');
    }

    /**
     * Ubah kata sandi akun sendiri. Token yang dipakai saat ini tetap aktif,
     * sedangkan sesi lain dicabut agar perubahan kata sandi benar-benar
     * mengamankan akun.
     */
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $user = $request->user();

        // Cast 'hashed' menyimpan kata sandi sebagai hash; nilai mentah tidak
        // pernah ditulis ke database, log, maupun respons. Flag wajib ganti
        // kata sandi dibersihkan setelah pengguna memilih kata sandi baru.
        $user->forceFill([
            'password' => $request->validated('password'),
            'must_change_password' => false,
        ])->save();

        $current = $user->currentAccessToken();
        $sessions = $user->tokens();

        if ($current instanceof PersonalAccessToken) {
            $sessions->whereKeyNot($current->getKey());
        }

        $sessions->delete();

        $this->audit->log(
            'user.password_changed',
            $user,
            null,
            ['email' => $user->email, 'other_sessions_revoked' => true],
            'Pengguna mengubah kata sandi sendiri.',
        );

        return ApiResponse::success(null, 'Kata sandi berhasil diperbarui. Sesi lain telah diakhiri.');
    }

    /**
     * Kirim tautan reset kata sandi. Status akun tidak pernah dibocorkan:
     * email tidak terdaftar dan email terdaftar menghasilkan respons sama.
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        Password::broker()->sendResetLink($request->only('email'));

        return ApiResponse::success(null, 'Jika email tersebut terdaftar, tautan reset kata sandi telah dikirim. Silakan periksa kotak masuk Anda.');
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $status = Password::broker()->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                // Cast 'hashed' memastikan kata sandi disimpan sebagai hash.
                // Kata sandi dipilih sendiri oleh pengguna, sehingga kewajiban
                // mengganti kata sandi default tidak lagi berlaku.
                $user->forceFill([
                    'password' => $password,
                    'must_change_password' => false,
                ])->save();

                // Token lama tidak boleh tetap aktif setelah reset.
                $user->tokens()->delete();

                event(new PasswordReset($user));
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            // Token kedaluwarsa, token tidak valid, dan email tidak terdaftar
            // memakai pesan yang sama agar tidak dapat dipakai enumerasi.
            throw ValidationException::withMessages([
                'token' => ['Tautan reset kata sandi tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.'],
            ]);
        }

        return ApiResponse::success(null, 'Kata sandi berhasil diubah. Silakan masuk dengan kata sandi baru Anda.');
    }
}
