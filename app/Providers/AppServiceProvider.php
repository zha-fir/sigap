<?php

namespace App\Providers;

use App\Models\JenisSurat;
use App\Models\Notifikasi;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->aturBatasPercobaan();

        View::composer('layouts.sidebar.kajur', function ($view) {
            $jumlahSuratBaru = Notifikasi::where(
                'user_id',
                auth()->id()
            )
                ->whereNotNull('pengajuan_id')
                ->whereNull('read_at')
                ->count();

            $arsipJenisSurats = JenisSurat::where('is_active', true)
                ->orderBy('id')
                ->get();

            $view->with([
                'jumlahSuratBaru' => $jumlahSuratBaru,
                'arsipJenisSurats' => $arsipJenisSurats,
            ]);
        });
        Paginator::useBootstrapFive();
    }

    // Batas longgar per IP. Batas gagal login per email diatur
    // di LoginController agar IP kampus bersama tidak mengunci semua orang.
    private function aturBatasPercobaan(): void
    {
        RateLimiter::for('login-ip', function (Request $request) {
            return Limit::perMinute(30)
                ->by($request->ip())
                ->response(function () {
                    return back()
                        ->withErrors([
                            'email' => 'Terlalu banyak percobaan masuk. Tunggu sekitar 1 menit lalu coba lagi.',
                        ])
                        ->onlyInput('email');
                });
        });

        RateLimiter::for('register-ip', function (Request $request) {
            return Limit::perMinute(10)
                ->by($request->ip())
                ->response(function () {
                    return back()
                        ->withErrors([
                            'email' => 'Terlalu banyak percobaan daftar. Tunggu sekitar 1 menit lalu coba lagi.',
                        ])
                        ->exceptInput(['password', 'password_confirmation']);
                });
        });
    }
}