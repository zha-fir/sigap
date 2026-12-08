<?php

namespace App\Providers;

use App\Models\JenisSurat;
use App\Models\Notifikasi;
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
}