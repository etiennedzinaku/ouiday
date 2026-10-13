<?php

namespace App\Http\Controllers\Couple;

use App\Enums\NotifyMode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Réglages du couple : fréquence des e-mails de réponses.
 */
class SettingsController extends CoupleController
{
    public function __invoke(Request $request): RedirectResponse
    {
        $wedding = $this->wedding($request);

        $data = $request->validate([
            'notify_mode' => ['required', Rule::enum(NotifyMode::class)],
        ]);

        $wedding->update($data);

        return back()->with('status', 'Vos préférences de notification sont enregistrées.');
    }
}
