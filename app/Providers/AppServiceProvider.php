<?php

namespace App\Providers;

use App\Models\Item;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Angka ringkasan stok untuk sidebar & lonceng notifikasi di setiap halaman.
        View::composer('layouts.app', function ($view) {
            $total = Item::count();
            $low = Item::lowStock()->count();

            $view->with('stockSummary', [
                'total' => $total,
                'low' => $low,
                'safe' => $total - $low,
            ]);
        });
    }
}
