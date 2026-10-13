<?php

namespace App\Http\Controllers\Wedding;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Wedding;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Compte de connexion du couple, créé par l'admin ou l'organisateur du mariage.
 *
 * Le mot de passe est généré aléatoirement et affiché UNE seule fois à
 * l'admin (avec un bouton pour l'envoyer au couple sur WhatsApp) ; il
 * n'est stocké que haché.
 */
class CoupleAccountController extends Controller
{
    public function store(Request $request, Wedding $wedding): RedirectResponse
    {
        $this->authorize('manageCoupleAccount', $wedding);
        abort_if($wedding->user_id !== null, 409, 'Ce mariage a déjà un compte couple.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:25', 'regex:/^[0-9+\s().-]{8,25}$/'],
        ], ['email.unique' => 'Un compte existe déjà avec cette adresse e-mail.'], [
            'name' => 'nom du compte', 'email' => 'adresse e-mail', 'phone' => 'téléphone',
        ]);

        $password = self::generatePassword();

        $user = new User($data + ['password' => $password]);
        $user->role = UserRole::Couple;
        $user->email_verified_at = now();
        $user->save();

        $wedding->update(['user_id' => $user->id]);

        return $this->withCredentials($wedding, $user, $password, 'Le compte du couple est créé.');
    }

    /** Nouveau mot de passe (le couple l'a perdu, ou première transmission). */
    public function resetPassword(Wedding $wedding): RedirectResponse
    {
        $this->authorize('manageCoupleAccount', $wedding);
        abort_unless($wedding->user, 404);

        $password = self::generatePassword();
        $wedding->user->update(['password' => $password]);

        return $this->withCredentials($wedding, $wedding->user, $password, 'Un nouveau mot de passe a été généré.');
    }

    /** 10 caractères faciles à lire et à saisir sur téléphone (sans 0/O, 1/l). */
    public static function generatePassword(): string
    {
        $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';

        return collect(range(1, 10))->map(fn () => $alphabet[random_int(0, strlen($alphabet) - 1)])->join('');
    }

    private function withCredentials(Wedding $wedding, User $user, string $password, string $message): RedirectResponse
    {
        return redirect()->to(route('weddings.edit', $wedding).'#acces')
            ->with('status', $message)
            ->with('section', 'acces')
            // Affiché une seule fois (session « flash »), jamais stocké en clair.
            ->with('credentials', ['email' => $user->email, 'password' => $password, 'phone' => $user->phone]);
    }
}
