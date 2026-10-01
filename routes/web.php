<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Couple\DashboardController as CoupleDashboardController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Page d'accueil publique (remplacée par la landing page en phase 6).
Route::get('/', function () {
    return view('welcome');
});

/*
| Après connexion, Breeze redirige vers « dashboard » : on aiguille
| ensuite chaque compte vers son espace selon son rôle.
*/
Route::get('/dashboard', function () {
    return request()->user()->isAdmin()
        ? redirect()->route('admin.dashboard')
        : redirect()->route('couple.dashboard');
})->middleware('auth')->name('dashboard');

// Espace administrateur (gérant de la plateforme).
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', AdminDashboardController::class)->name('dashboard');
    });

// Espace du couple.
Route::middleware(['auth', 'role:couple'])
    ->prefix('mon-mariage')
    ->name('couple.')
    ->group(function () {
        Route::get('/', CoupleDashboardController::class)->name('dashboard');
    });

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

require __DIR__.'/auth.php';
