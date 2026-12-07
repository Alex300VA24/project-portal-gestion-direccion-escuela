<?php

use App\Http\Controllers\PortalController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check()
    ? redirect()->route('dashboard')
    : view('landing.index'))
    ->name('landing');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [PortalController::class, 'home'])->name('dashboard');
    Route::get('/portal/modulos', [PortalController::class, 'modules'])->name('portal.modules');
    Route::get('/portal/ayuda', fn () => view('portal.help'))->name('portal.help');
    Route::post('/portal/rol', [PortalController::class, 'setRole'])->name('portal.role');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
