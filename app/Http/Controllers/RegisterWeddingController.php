<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\WeddingSetup;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Inscription en ligne, sans passer par l'équipe OuiDay :
 * - un couple crée son compte et son invitation (version d'essai, puis
 *   formule activée par l'équipe une fois le paiement reçu) ;
 * - un organisateur de mariages crée son compte, puis ses mariages.
 */
class RegisterWeddingController extends Controller
{
    public function create(Request $request): View
    {
        return view('auth.signup', [
            'type' => $request->query('profil') === 'organisateur' ? 'organisateur' : 'couple',
            'plan' => $request->query('formule'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $isOrganizer = $request->input('type') === 'organisateur';

        $rules = [
            'type' => ['required', Rule::in(['couple', 'organisateur'])],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)],
            'phone' => ['required', 'string', 'max:25', 'regex:/^[0-9+\s().-]{8,25}$/'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ];

        if (! $isOrganizer) {
            $rules += WeddingSetup::rules();
        }

        $data = $request->validate($rules, [
            'email.unique' => 'Un compte existe déjà avec cette adresse e-mail. Connectez-vous plutôt.',
            'phone.regex' => 'Le numéro WhatsApp n\'est pas valide (ex : 90 12 34 56).',
        ], WeddingSetup::attributeNames() + [
            'name' => $isOrganizer ? 'nom de votre agence' : 'vos noms',
            'email' => 'adresse e-mail',
            'phone' => 'numéro WhatsApp',
            'password' => 'mot de passe',
        ]);

        $user = DB::transaction(function () use ($data, $isOrganizer) {
            $user = new User([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => $data['password'],
            ]);
            $user->role = $isOrganizer ? UserRole::Organisateur : UserRole::Couple;
            $user->save();

            if (! $isOrganizer) {
                WeddingSetup::create($data, ['user_id' => $user->id]);
            }

            return $user;
        });

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        if ($isOrganizer) {
            return redirect()->route('organizer.dashboard')
                ->with('status', 'Bienvenue sur OuiDay ! Créez votre premier mariage.');
        }

        return redirect()->route('weddings.edit', $user->wedding)
            ->with('status', 'Votre invitation est créée 🎉 Ajoutez votre programme, vos textes et vos photos.');
    }
}
