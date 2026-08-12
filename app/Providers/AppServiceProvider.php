<?php

namespace App\Providers;

use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Support\Carbon;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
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
        // Halaman masuk memakai URL berbahasa Indonesia, bukan /login bawaan.
        Authenticate::redirectUsing(fn () => route('masuk'));

        // Pengguna yang sudah masuk diarahkan ke dashboard sesuai rolenya.
        RedirectIfAuthenticated::redirectUsing(
            fn () => auth()->user()?->role()?->dashboard() ?? '/',
        );

        // Tanggal & nama bulan tampil dalam bahasa Indonesia di seluruh UI.
        Carbon::setLocale('id');
    }
}
