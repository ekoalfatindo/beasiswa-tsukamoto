<?php

namespace App\Providers;

use App\Models\User;
use App\Policies\RolePolicy;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Role::class, RolePolicy::class);

        Gate::define('reset-analysis', fn (User $user): bool => $user->hasPermissionTo('analysis-reset'));

        // Tautan reset kata sandi selalu mengarah ke halaman SPA, bukan ke API.
        ResetPassword::createUrlUsing(function (User $user, string $token): string {
            $query = http_build_query([
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ]);

            return rtrim((string) config('app.frontend_url'), '/').'/reset-password?'.$query;
        });

        RateLimiter::for('login', function (Request $request) {
            $key = mb_strtolower((string) $request->input('email')).'|'.$request->ip();

            return Limit::perMinute(5)->by($key);
        });

        // Permintaan tautan reset dibatasi per email + IP agar tidak dapat
        // dipakai untuk membanjiri kotak masuk atau menebak email terdaftar.
        RateLimiter::for('forgot-password', function (Request $request) {
            $key = mb_strtolower((string) $request->input('email')).'|'.$request->ip();

            return Limit::perMinute(5)->by($key);
        });

        RateLimiter::for('password-reset', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        // Ubah kata sandi sendiri: batasi per pengguna + IP agar kata sandi
        // tidak dapat ditebak berulang kali lewat sesi yang sama.
        RateLimiter::for('password-change', function (Request $request) {
            $key = (string) ($request->user()?->id ?? 'guest').'|'.$request->ip();

            return Limit::perMinute(5)->by($key);
        });

        // Reset oleh admin: batasi per akun admin agar penyalahgunaan sesi
        // tidak dapat mereset banyak akun dalam waktu singkat.
        RateLimiter::for('admin-password-reset', function (Request $request) {
            $key = (string) ($request->user()?->id ?? 'guest').'|'.$request->ip();

            return Limit::perMinute(10)->by($key);
        });

        RateLimiter::for('analysis-reset', function (Request $request) {
            $key = (string) ($request->user()?->id ?? 'guest').'|'.$request->ip();

            return Limit::perMinute(3)->by($key);
        });
    }
}
