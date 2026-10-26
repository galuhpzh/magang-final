<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        // Login memakai NIS atau NIP + password (bukan email). User nonaktif
        // (is_active = false) ditolak dan kasus gagal apa pun menghasilkan
        // null, sehingga pesan error seragam ("auth.failed").
        Fortify::authenticateUsing(function (Request $request): ?User {
            $login = trim((string) $request->input(Fortify::username()));

            if ($login === '') {
                return null;
            }

            $user = User::query()
                ->where(function ($query) use ($login): void {
                    $query->where('nis', $login)->orWhere('nip', $login);
                })
                ->first();

            if (! $user instanceof User) {
                return null;
            }

            if (! $user->is_active) {
                return null;
            }

            return Hash::check($request->input('password'), $user->password) ? $user : null;
        });

        // Fortify secara bawaan memvalidasi ulang kredensial memakai kolom
        // username (`login`), yang tidak ada di tabel users. Konfirmasi kata
        // sandi cukup memeriksa hash kata sandi milik user yang sedang login.
        Fortify::confirmPasswordsUsing(function (User $user, ?string $password): bool {
            return $password !== null && Hash::check($password, $user->password);
        });
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => Inertia::render('auth/Login', [
            'status' => $request->session()->get('status'),
        ]));

        // Konfirmasi password tetap dibutuhkan halaman keamanan
        // (middleware RequirePassword pada settings/security).
        Fortify::confirmPasswordView(fn () => Inertia::render('auth/ConfirmPassword'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });
    }
}
