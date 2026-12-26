<?php

declare(strict_types=1);

use Dskripchenko\LaravelDebugbar\Http\Controllers\DebugbarController;
use Illuminate\Support\Facades\Route;

Route::prefix(trim((string) config('debugbar.path'), '/'))
    ->middleware((array) config('debugbar.route_middleware', ['web']))
    ->name('debugbar.')
    ->group(function (): void {
        Route::get('assets/debugbar.js', [DebugbarController::class, 'script'])->name('script');
        Route::get('state', [DebugbarController::class, 'state'])->name('state');
        Route::get('requests', [DebugbarController::class, 'index'])->name('requests');
        Route::delete('requests', [DebugbarController::class, 'clear'])->name('clear');
        Route::get('requests/{id}', [DebugbarController::class, 'show'])->name('show');
        Route::put('modes', [DebugbarController::class, 'updateModes'])->name('modes');
        Route::post('console', [DebugbarController::class, 'console'])->name('console');
    });
