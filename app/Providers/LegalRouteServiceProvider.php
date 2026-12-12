<?php

namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class LegalRouteServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Route::view('/privacy', 'legal', ['doc' => 'privacy'])->name('legal.privacy');
        Route::view('/terms', 'legal', ['doc' => 'terms'])->name('legal.terms');
    }
}