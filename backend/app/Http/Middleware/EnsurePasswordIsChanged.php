<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menegakkan kewajiban ganti kata sandi di sisi server.
 *
 * Akun yang baru direset ke kata sandi default hanya boleh mengakses endpoint
 * autentikasi dasar (me/logout/change-password) sampai kata sandinya diganti.
 * Menyembunyikan menu di frontend saja tidak cukup: endpoint lain tetap harus
 * menolak permintaan.
 */
final class EnsurePasswordIsChanged
{
    /** @var array<int, string> */
    private const ALLOWED_PATHS = [
        'api/v1/auth/me',
        'api/v1/auth/logout',
        'api/v1/auth/change-password',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! (bool) $user->must_change_password) {
            return $next($request);
        }

        if ($request->is(...self::ALLOWED_PATHS)) {
            return $next($request);
        }

        return response()->json([
            'success' => false,
            'message' => 'Anda wajib mengganti kata sandi default sebelum melanjutkan.',
            'code' => 'password_change_required',
        ], 403);
    }
}
