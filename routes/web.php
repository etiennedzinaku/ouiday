<?php

use App\Http\Controllers\Admin\CoupleAccountController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\PreviewController;
use App\Http\Controllers\Admin\WeddingController;
use App\Http\Controllers\CheckinController;
use App\Http\Controllers\Couple\BulkSendController;
use App\Http\Controllers\Couple\DashboardController as CoupleDashboardController;
use App\Http\Controllers\Couple\ExportController;
use App\Http\Controllers\Couple\GuestController;
use App\Http\Controllers\Couple\ImportController;
use App\Http\Controllers\Couple\MessageController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TicketController;
use App\Models\Guest;
use App\Support\OgImage;
use Illuminate\Support\Facades\Route;

// Page d'accueil publique (landing page).
Route::get('/', function () {
    // Mariage de démonstration Royal Kente : son aperçu WhatsApp illustre la page.
    $demo = Guest::with('wedding')->firstWhere('token', config('ouiday.demo_tokens.royal_kente'))?->wedding;

    return view('welcome', [
        'ogImage' => OgImage::forBrand(),
        'demoPreview' => $demo ? OgImage::forWedding($demo) : null,
    ]);
})->name('home');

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

// Invitation PDF avec billet d'entrée (invités confirmés uniquement).
Route::get('/i/{guest:token}/invitation.pdf', [InvitationController::class, 'ticket'])
    ->where('guest', '[A-Za-z0-9]{32}')
    ->middleware('throttle:20,1')
    ->name('invitation.ticket');

Route::post('/i/{guest:token}', [InvitationController::class, 'respond'])
    ->where('guest', '[A-Za-z0-9]{32}')
    ->middleware('throttle:rsvp')
    ->name('invitation.respond');

// Page « billet » ouverte quand on scanne un QR code avec un appareil photo ordinaire.
Route::get('/billet/{code}', [TicketController::class, 'show'])
    ->where('code', '[A-Za-z0-9-]{12,16}')
    ->middleware('throttle:60,1')
    ->name('ticket.show');

/*
| Accueil des invités le jour J : lien secret + code PIN, sans compte.
*/
Route::prefix('/accueil/{wedding:checkin_key}')
    ->where(['wedding' => '[A-Za-z0-9]{24}'])
    ->name('checkin.')
    ->group(function () {
        Route::get('/', [CheckinController::class, 'show'])->name('show');
        Route::post('/', [CheckinController::class, 'unlock'])->middleware('throttle:checkin-pin')->name('unlock');
        Route::post('/quitter', [CheckinController::class, 'lock'])->name('lock');
        Route::post('/scan', [CheckinController::class, 'scan'])->middleware('throttle:240,1')->name('scan');
        Route::get('/recherche', [CheckinController::class, 'search'])->middleware('throttle:120,1')->name('search');
        Route::post('/invites/{guest}', [CheckinController::class, 'admitGuest'])->middleware('throttle:240,1')->name('admit');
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

        // Mariages : création, fiche en sections, activation.
        Route::get('/mariages/nouveau', [WeddingController::class, 'create'])->name('weddings.create');
        Route::post('/mariages', [WeddingController::class, 'store'])->name('weddings.store');
        Route::get('/mariages/{wedding}', [WeddingController::class, 'edit'])->name('weddings.edit');
        Route::put('/mariages/{wedding}/informations', [WeddingController::class, 'updateInfo'])->name('weddings.info');
        Route::put('/mariages/{wedding}/apparence', [WeddingController::class, 'updateDesign'])->name('weddings.design');
        Route::put('/mariages/{wedding}/contenus', [WeddingController::class, 'updateContent'])->name('weddings.content');
        Route::post('/mariages/{wedding}/medias', [WeddingController::class, 'updateMedia'])->name('weddings.media');
        Route::put('/mariages/{wedding}/acces', [WeddingController::class, 'updateAccess'])->name('weddings.access');
        Route::patch('/mariages/{wedding}/activation', [WeddingController::class, 'toggle'])->name('weddings.toggle');
        Route::get('/mariages/{wedding}/apercu', PreviewController::class)->name('weddings.preview');

        // Programme du mariage.
        Route::post('/mariages/{wedding}/evenements', [EventController::class, 'store'])->name('events.store');
        Route::put('/mariages/{wedding}/evenements/{event}', [EventController::class, 'update'])->name('events.update');
        Route::delete('/mariages/{wedding}/evenements/{event}', [EventController::class, 'destroy'])->name('events.destroy');

        // Compte de connexion du couple.
        Route::post('/mariages/{wedding}/compte-couple', [CoupleAccountController::class, 'store'])->name('couple-account.store');
        Route::post('/mariages/{wedding}/compte-couple/mot-de-passe', [CoupleAccountController::class, 'resetPassword'])->name('couple-account.reset');
    });

// Espace du couple.
Route::middleware(['auth', 'role:couple'])
    ->prefix('mon-mariage')
    ->name('couple.')
    ->group(function () {
        Route::get('/', CoupleDashboardController::class)->name('dashboard');

        // Invités : liste, ajout, modification, suppression, envoi WhatsApp.
        Route::get('/invites', [GuestController::class, 'index'])->name('guests.index');
        Route::get('/invites/ajouter', [GuestController::class, 'create'])->name('guests.create');
        Route::post('/invites', [GuestController::class, 'store'])->name('guests.store');
        Route::get('/invites/importer', [ImportController::class, 'create'])->name('guests.import');
        Route::post('/invites/importer', [ImportController::class, 'store'])->name('guests.import.store');
        Route::get('/invites/modele-excel', [ImportController::class, 'template'])->name('guests.template');
        Route::get('/invites/export', ExportController::class)->name('guests.export');
        Route::get('/invites/envoi', BulkSendController::class)->name('guests.send');
        Route::put('/invites/message-whatsapp', [GuestController::class, 'updateTemplate'])->name('guests.template.update');
        Route::get('/invites/{guest}/modifier', [GuestController::class, 'edit'])->name('guests.edit');
        Route::put('/invites/{guest}', [GuestController::class, 'update'])->name('guests.update');
        Route::delete('/invites/{guest}', [GuestController::class, 'destroy'])->name('guests.destroy');
        Route::get('/invites/{guest}/whatsapp', [GuestController::class, 'whatsapp'])->name('guests.whatsapp');
        Route::post('/invites/{guest}/envoyee', [GuestController::class, 'markSent'])->name('guests.sent');

        Route::get('/messages', MessageController::class)->name('messages');
    });

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

require __DIR__.'/auth.php';
