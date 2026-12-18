<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\PlanController as AdminPlanController;
use App\Http\Controllers\Admin\SurprisePaymentController as AdminSurprisePaymentController;
use App\Http\Controllers\Admin\WeddingController as AdminWeddingController;
use App\Http\Controllers\AlbumController;
use App\Http\Controllers\CheckinController;
use App\Http\Controllers\Couple\AlbumController as CoupleAlbumController;
use App\Http\Controllers\Couple\BulkSendController;
use App\Http\Controllers\Couple\DashboardController as CoupleDashboardController;
use App\Http\Controllers\Couple\ExportController;
use App\Http\Controllers\Couple\GuestController;
use App\Http\Controllers\Couple\HostController;
use App\Http\Controllers\Couple\ImportController;
use App\Http\Controllers\Couple\LiveController;
use App\Http\Controllers\Couple\MessageController;
use App\Http\Controllers\Couple\QuizController as CoupleQuizController;
use App\Http\Controllers\Couple\SeatingController;
use App\Http\Controllers\Couple\SettingsController;
use App\Http\Controllers\Couple\TrashController;
use App\Http\Controllers\Couple\VoiceBlessingController as CoupleVoiceBlessingController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\InvitationQuizController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Organizer\DashboardController as OrganizerDashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\QuizScreenController;
use App\Http\Controllers\Surprise\BuilderController as SurpriseBuilderController;
use App\Http\Controllers\Surprise\BuilderMediaController as SurpriseBuilderMediaController;
use App\Http\Controllers\Surprise\CardController as SurpriseCardController;
use App\Http\Controllers\Surprise\LandingController as SurpriseLandingController;
use App\Http\Controllers\Surprise\PaymentController as SurprisePaymentController;
use App\Http\Controllers\Surprise\PreviewController as SurprisePreviewController;
use App\Http\Controllers\Surprise\RecoverController as SurpriseRecoverController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\VoiceBlessingController;
use App\Http\Controllers\Wedding\CoupleAccountController;
use App\Http\Controllers\Wedding\EventController;
use App\Http\Controllers\Wedding\PreviewController;
use App\Http\Controllers\Wedding\WeddingController;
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

// Langue des pages publiques (français / anglais), mémorisée un an.
Route::get('/langue/{locale}', function (string $locale) {
    return back()->withCookie(cookie()->forever('ouiday_lang', $locale));
})->whereIn('locale', ['fr', 'en'])->name('locale');

/*
| Cartes surprises (anniversaire, nouvel an) : présentation, puis création
| sans compte sur le lien privé du brouillon (jeton de 32 caractères).
*/
Route::prefix('/surprise')->name('surprise.')->group(function () {
    Route::get('/', SurpriseLandingController::class)->name('landing');
    Route::get('/creer', [SurpriseBuilderController::class, 'start'])->name('start');
    Route::post('/creer', [SurpriseBuilderController::class, 'store'])->middleware('throttle:surprise-create')->name('store');

    // « J'ai déjà payé » : numéro payeur + ID de transaction.
    Route::get('/retrouver', [SurpriseRecoverController::class, 'show'])->name('recover');
    Route::post('/retrouver', [SurpriseRecoverController::class, 'find'])->middleware('throttle:surprise-recover')->name('recover.find');

    Route::prefix('/creer/{card:owner_token}')
        ->where(['card' => '[A-Za-z0-9]{32}'])
        ->name('builder.')
        ->scopeBindings()
        ->group(function () {
            Route::get('/', [SurpriseBuilderController::class, 'edit'])->name('edit');
            Route::get('/apercu', SurprisePreviewController::class)->name('preview');
            Route::patch('/', [SurpriseBuilderController::class, 'update'])->middleware('throttle:surprise-builder')->name('update');
            Route::post('/medias', [SurpriseBuilderMediaController::class, 'store'])->middleware('throttle:surprise-upload')->name('media.store');
            Route::get('/medias/{media}', [SurpriseBuilderMediaController::class, 'show'])->whereNumber('media')->name('media.show');
            Route::delete('/medias/{media}', [SurpriseBuilderMediaController::class, 'destroy'])->whereNumber('media')->middleware('throttle:surprise-media-delete')->name('media.destroy');
        });

    // Paiement Flooz / T-Money et page d'attente, sur le même lien privé.
    Route::prefix('/creer/{card:owner_token}')
        ->where(['card' => '[A-Za-z0-9]{32}'])
        ->name('payment.')
        ->group(function () {
            Route::get('/paiement', [SurprisePaymentController::class, 'show'])->name('show');
            Route::post('/paiement', [SurprisePaymentController::class, 'store'])->middleware('throttle:surprise-payment')->name('store');
            Route::post('/paiement/code', [SurprisePaymentController::class, 'applyCode'])->middleware('throttle:surprise-promo-code')->name('code');
            Route::delete('/paiement/code', [SurprisePaymentController::class, 'removeCode'])->name('code.remove');
            Route::get('/attente', [SurprisePaymentController::class, 'waiting'])->name('waiting');
            Route::get('/statut', [SurprisePaymentController::class, 'status'])->middleware('throttle:surprise-status')->name('status');
        });
});

// Carte du destinataire, sur son lien cadeau (créé à la validation du paiement).
Route::prefix('/s/{card:gift_token}')
    ->where(['card' => '[A-Za-z0-9]{32}'])
    ->name('surprise.card')
    ->scopeBindings()
    ->group(function () {
        Route::get('/', [SurpriseCardController::class, 'show'])->name('');
        Route::get('/medias/{media}', [SurpriseCardController::class, 'media'])->whereNumber('media')->name('.media');
        Route::post('/evenements', [SurpriseCardController::class, 'event'])->middleware('throttle:surprise-card-event')->name('.event');
    });

/*
| Invitation d'un invité : accès uniquement par son lien unique, sans compte.
| Le jeton fait exactement 32 caractères alphanumériques.
*/
Route::prefix('/i/{guest:token}')
    ->where(['guest' => '[A-Za-z0-9]{32}'])
    ->name('invitation.')
    ->group(function () {
        Route::get('/', [InvitationController::class, 'show'])->name('show');
        Route::post('/', [InvitationController::class, 'respond'])->middleware('throttle:rsvp')->name('respond');
        Route::get('/agenda/{event}.ics', [InvitationController::class, 'calendar'])->whereNumber('event')->name('calendar');
        // Invitation PDF avec billet d'entrée (invités confirmés uniquement).
        Route::get('/invitation.pdf', [InvitationController::class, 'ticket'])->middleware('throttle:20,1')->name('ticket');
        // Photos déposées dans l'album depuis l'invitation.
        Route::post('/photos', [AlbumController::class, 'storeFromInvitation'])->middleware('throttle:30,1')->name('photos');
        // Bénédiction vocale laissée aux mariés (et réécoutée par l'invité).
        Route::post('/benediction', [VoiceBlessingController::class, 'store'])->middleware('throttle:10,1')->name('blessing');
        Route::get('/benediction', [VoiceBlessingController::class, 'show'])->middleware('throttle:30,1')->name('blessing.play');
        // Jeu des mariés : état de la partie et réponse de l'invité.
        Route::get('/jeu', [QuizController::class, 'state'])->middleware('throttle:quiz')->name('quiz');
        Route::post('/jeu', [QuizController::class, 'answer'])->middleware('throttle:quiz')->name('quiz.answer');
        // Quiz « Connaissez-vous les mariés ? » en bas de l'invitation, avant le mariage.
        Route::post('/quiz', [InvitationQuizController::class, 'store'])->middleware('throttle:10,1')->name('couple-quiz');
    });

/*
| Écran du jeu des mariés, projeté dans la salle : lien secret confié à
| l'animateur, qui fait avancer la partie.
*/
Route::prefix('/jeu/{wedding:quiz_key}')
    ->where(['wedding' => '[A-Za-z0-9]{24}'])
    ->name('quiz.screen')
    ->group(function () {
        Route::get('/', [QuizScreenController::class, 'show'])->name('');
        Route::get('/etat', [QuizScreenController::class, 'state'])->middleware('throttle:quiz')->name('.state');
        Route::post('/suivant', [QuizScreenController::class, 'advance'])->middleware('throttle:quiz')->name('.advance');
    });

// Page « billet » ouverte quand on scanne un QR code avec un appareil photo ordinaire.
Route::get('/billet/{code}', [TicketController::class, 'show'])
    ->where('code', '[A-Za-z0-9-]{12,16}')
    ->middleware('throttle:60,1')
    ->name('ticket.show');

// Album partagé : QR code posé sur les tables, ouvert à tous les invités présents.
Route::prefix('/album/{wedding:album_key}')
    ->where(['wedding' => '[A-Za-z0-9]{24}'])
    ->name('album.')
    ->group(function () {
        Route::get('/', [AlbumController::class, 'show'])->name('show');
        Route::post('/', [AlbumController::class, 'store'])->middleware('throttle:30,1')->name('store');
    });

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
        // Mode hors ligne : liste des invités téléchargée, entrées envoyées au retour du réseau.
        Route::get('/donnees', [CheckinController::class, 'offlineData'])->middleware('throttle:60,1')->name('data');
        Route::post('/synchro', [CheckinController::class, 'sync'])->middleware('throttle:60,1')->name('sync');
        Route::get('/sw.js', [CheckinController::class, 'serviceWorker'])->name('sw');
    });

/*
| Après connexion, Breeze redirige vers « dashboard » : on aiguille
| ensuite chaque compte vers son espace selon son rôle.
*/
Route::get('/dashboard', function () {
    $user = request()->user();

    return match (true) {
        $user->isAdmin() => redirect()->route('admin.dashboard'),
        $user->isOrganizer() => redirect()->route('organizer.dashboard'),
        default => redirect()->route('couple.dashboard'),
    };
})->middleware('auth')->name('dashboard');

// Espace administrateur (gérant de la plateforme).
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', AdminDashboardController::class)->name('dashboard');
        Route::get('/mariages/nouveau', [AdminWeddingController::class, 'create'])->name('weddings.create');
        Route::post('/mariages', [AdminWeddingController::class, 'store'])->name('weddings.store');
        Route::patch('/mariages/{wedding}/activation', [AdminWeddingController::class, 'toggle'])->name('weddings.toggle');
        // Formule offerte ou payée en espèces.
        Route::put('/mariages/{wedding}/formule', AdminPlanController::class)->name('weddings.plan');
        // Gérer les invités d'un mariage (import, ajout, envoi) à la place du couple.
        Route::post('/mariages/{wedding}/gerer', [AdminWeddingController::class, 'manage'])->name('weddings.manage');

        // Cartes surprises : paiements Flooz / T-Money à valider.
        Route::get('/cartes-surprises', [AdminSurprisePaymentController::class, 'index'])->name('surprise.payments');
        Route::post('/cartes-surprises/paiements/{payment}/valider', [AdminSurprisePaymentController::class, 'validatePayment'])->name('surprise.payments.validate');
        Route::post('/cartes-surprises/paiements/{payment}/refuser', [AdminSurprisePaymentController::class, 'reject'])->name('surprise.payments.reject');
        Route::get('/cartes-surprises/paiements/{payment}/capture', [AdminSurprisePaymentController::class, 'screenshot'])->name('surprise.payments.screenshot');
    });

// Espace organisateur (wedding planner) : ses mariages.
Route::middleware(['auth', 'role:organisateur'])
    ->prefix('organisateur')
    ->name('organizer.')
    ->group(function () {
        Route::get('/', [OrganizerDashboardController::class, 'index'])->name('dashboard');
        Route::post('/mariages', [OrganizerDashboardController::class, 'store'])->name('weddings.store');
        Route::post('/mariages/{wedding}/gerer', [OrganizerDashboardController::class, 'select'])->name('weddings.select');
    });

/*
| Fiche d'un mariage (textes, thème, programme, médias, accès) : admin,
| couple et organisateur ; les droits sont vérifiés par WeddingPolicy.
*/
Route::middleware(['auth', 'role:admin,couple,organisateur'])
    ->prefix('mariages/{wedding}')
    ->name('weddings.')
    ->group(function () {
        Route::get('/', [WeddingController::class, 'edit'])->name('edit');
        Route::put('/informations', [WeddingController::class, 'updateInfo'])->name('info');
        Route::put('/apparence', [WeddingController::class, 'updateDesign'])->name('design');
        Route::put('/contenus', [WeddingController::class, 'updateContent'])->name('content');
        Route::post('/medias', [WeddingController::class, 'updateMedia'])->name('media');
        Route::put('/acces', [WeddingController::class, 'updateAccess'])->name('access');
        Route::get('/apercu', PreviewController::class)->name('preview');

        Route::post('/evenements', [EventController::class, 'store'])->name('events.store');
        Route::put('/evenements/{event}', [EventController::class, 'update'])->name('events.update');
        Route::delete('/evenements/{event}', [EventController::class, 'destroy'])->name('events.destroy');

        Route::post('/compte-couple', [CoupleAccountController::class, 'store'])->name('couple-account.store');
        Route::post('/compte-couple/mot-de-passe', [CoupleAccountController::class, 'resetPassword'])->name('couple-account.reset');
    });

// Espace de gestion du mariage : le couple, ou l'organisateur et l'admin sur le mariage choisi.
Route::middleware(['auth', 'role:admin,couple,organisateur'])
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

        // Corbeille : invités supprimés, restaurables pendant 30 jours.
        Route::get('/invites/corbeille', [TrashController::class, 'index'])->name('guests.trash');
        Route::post('/invites/corbeille/{guestId}', [TrashController::class, 'restore'])->whereNumber('guestId')->name('guests.restore');
        Route::delete('/invites/corbeille/{guestId}', [TrashController::class, 'destroy'])->whereNumber('guestId')->name('guests.force-delete');

        Route::get('/invites/{guest}/modifier', [GuestController::class, 'edit'])->name('guests.edit');
        Route::put('/invites/{guest}', [GuestController::class, 'update'])->name('guests.update');
        Route::delete('/invites/{guest}', [GuestController::class, 'destroy'])->name('guests.destroy');
        Route::get('/invites/{guest}/whatsapp', [GuestController::class, 'whatsapp'])->name('guests.whatsapp');
        Route::post('/invites/{guest}/envoyee', [GuestController::class, 'markSent'])->name('guests.sent');
        Route::put('/invites/{guest}/cote', [GuestController::class, 'assignSide'])->name('guests.side');
        Route::post('/invites/personnes', [HostController::class, 'store'])->name('hosts.store');
        Route::delete('/invites/personnes/{host}', [HostController::class, 'destroy'])->name('hosts.destroy');
        Route::post('/invites/{guest}/nouveau-lien', [GuestController::class, 'regenerate'])->name('guests.regenerate');

        Route::get('/messages', MessageController::class)->name('messages');

        // Le jour J en direct.
        Route::get('/jour-j', [LiveController::class, 'show'])->name('live');
        Route::get('/jour-j/donnees', [LiveController::class, 'data'])->name('live.data');

        // Plan de tables.
        Route::get('/tables', [SeatingController::class, 'index'])->name('seating');
        Route::post('/tables', [SeatingController::class, 'store'])->name('seating.store');
        Route::put('/tables/{table}', [SeatingController::class, 'update'])->name('seating.update');
        Route::patch('/tables/{table}/position', [SeatingController::class, 'move'])->name('seating.move');
        Route::delete('/tables/{table}', [SeatingController::class, 'destroy'])->name('seating.destroy');
        Route::patch('/tables/invites/{guest}', [SeatingController::class, 'assign'])->name('seating.assign');

        // Album photo partagé : modération et téléchargement.
        Route::get('/album', [CoupleAlbumController::class, 'index'])->name('album');
        Route::patch('/album/{photo}', [CoupleAlbumController::class, 'toggle'])->name('album.toggle');
        Route::delete('/album/{photo}', [CoupleAlbumController::class, 'destroy'])->name('album.destroy');
        Route::get('/album/telecharger', [CoupleAlbumController::class, 'download'])->name('album.download');
        Route::get('/album/qr-code', [CoupleAlbumController::class, 'qrCode'])->name('album.qr');

        // Bénédictions vocales : écoute, coups de cœur, téléchargement.
        Route::get('/benedictions', [CoupleVoiceBlessingController::class, 'index'])->name('blessings');
        Route::put('/benedictions/activation', [CoupleVoiceBlessingController::class, 'toggle'])->name('blessings.toggle');
        Route::get('/benedictions/telecharger', [CoupleVoiceBlessingController::class, 'download'])->name('blessings.download');
        Route::get('/benedictions/{blessing}/audio', [CoupleVoiceBlessingController::class, 'play'])->name('blessings.play');
        Route::patch('/benedictions/{blessing}', [CoupleVoiceBlessingController::class, 'favorite'])->name('blessings.favorite');
        Route::delete('/benedictions/{blessing}', [CoupleVoiceBlessingController::class, 'destroy'])->name('blessings.destroy');

        // Jeu des mariés : questions, activation, remise à zéro.
        Route::get('/jeu', [CoupleQuizController::class, 'index'])->name('quiz');
        Route::put('/jeu/activation', [CoupleQuizController::class, 'toggle'])->name('quiz.toggle');
        Route::put('/jeu/mode', [CoupleQuizController::class, 'mode'])->name('quiz.mode');
        Route::get('/jeu/resultats', [CoupleQuizController::class, 'results'])->name('quiz.results');
        Route::post('/jeu/remise-a-zero', [CoupleQuizController::class, 'reset'])->name('quiz.reset');
        Route::post('/jeu/questions', [CoupleQuizController::class, 'store'])->name('quiz.store');
        Route::put('/jeu/questions/{question}', [CoupleQuizController::class, 'update'])->name('quiz.update');
        Route::patch('/jeu/questions/{question}/ordre', [CoupleQuizController::class, 'move'])->name('quiz.move');
        Route::delete('/jeu/questions/{question}', [CoupleQuizController::class, 'destroy'])->name('quiz.destroy');

        // Réglages : notifications, langue, mot de remerciement.
        Route::put('/reglages', SettingsController::class)->name('settings');
    });

// Notifications (cloche du menu) : couple, organisateur et admin.
Route::middleware('auth')->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
    Route::post('/notifications/lues', [NotificationController::class, 'markAllRead'])->name('notifications.read');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

require __DIR__.'/auth.php';
