<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Couple\DashboardController as CoupleDashboardController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Page d'accueil publique (remplacée par la landing page en phase 6).
Route::get('/', function () {
    return view('welcome');
});

/*
| Invitation d'un invité : accès uniquement par son lien unique, sans compte.
| Le jeton fait exactement 32 caractères alphanumériques.
*/
Route::get('/i/{guest:token}', [InvitationController::class, 'show'])
    ->where('guest', '[A-Za-z0-9]{32}')
    ->name('invitation.show');

Route::get('/i/{guest:token}/agenda/{event}.ics', [InvitationController::class, 'calendar'])
    ->where('guest', '[A-Za-z0-9]{32}')
    ->whereNumber('event')
    ->name('invitation.calendar');

Route::post('/i/{guest:token}', [InvitationController::class, 'respond'])
    ->where('guest', '[A-Za-z0-9]{32}')
    ->middleware('throttle:rsvp')
    ->name('invitation.respond');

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
