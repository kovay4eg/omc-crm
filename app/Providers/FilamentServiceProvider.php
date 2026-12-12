<?php

namespace App\Providers;

use Filament\Facades\Filament;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class FilamentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (! $this->app->routesAreCached()) {
            Livewire::setUpdateRoute(fn ($handle, string $path) => Route::post($path, $handle)
                ->middleware(['web', 'throttle:120,1,crm-livewire:'])
                ->name('omc-livewire.update'));
        }

        Filament::registerRenderHook(
            'panels::body.end',
            fn () => view('filament.components.save-button-watcher')
        );
    }
}
