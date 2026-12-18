<?php

namespace App\Http\Controllers\Surprise;

use App\Enums\Surprise\Occasion;
use App\Http\Controllers\Controller;
use App\Models\SurpriseCard;
use App\Models\SurprisePromoCode;
use App\Support\Surprise\CardBuilder;
use App\Support\Surprise\SurpriseModules;
use App\Support\Surprise\Themes\SurpriseTheme;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Création d'une carte surprise, sans compte : choix de l'occasion et du
 * thème, puis conversation une question par écran sur le lien privé du
 * brouillon (/surprise/creer/{owner_token}).
 */
class BuilderController extends Controller
{
    /** Choix de l'occasion puis du thème. */
    public function start(): View
    {
        return view('surprise.start', [
            'occasions' => Occasion::cases(),
            'themes' => SurpriseModules::themes()->map(fn (SurpriseTheme $theme) => [
                'key' => $theme->key(),
                'label' => $theme->label(),
                'tagline' => $theme->tagline(),
                'occasions' => array_map(fn (Occasion $occasion) => $occasion->value, $theme->occasions()),
            ])->values(),
        ]);
    }

    /** Crée le brouillon, avec le code promo du lien /surprise?code=... s'il y en a un. */
    public function store(Request $request): RedirectResponse
    {
        $valid = $request->validate([
            'occasion' => ['required', Rule::enum(Occasion::class)],
            'theme' => ['required', Rule::in(SurpriseModules::themes(Occasion::tryFrom((string) $request->input('occasion')))->keys())],
        ]);

        $card = new SurpriseCard([
            'occasion' => $valid['occasion'],
            'theme' => $valid['theme'],
            'timezone' => SurpriseCard::DEFAULT_TIMEZONE,
        ]);

        if ($card->occasion === Occasion::NewYear) {
            $card->opensAtNewYear(CardBuilder::nextNewYear($card->timezone));
        }

        $card->promo_code_id = SurprisePromoCode::findForInput($request->cookie(LandingController::PROMO_COOKIE))?->id;
        $card->save();

        return redirect()->route('surprise.builder.edit', $card->owner_token);
    }

    public function edit(SurpriseCard $card): View
    {
        abort_unless($card->isEditable(), 403);
        $card->load('media');

        return view('surprise.builder', [
            'card' => $card,
            'screens' => CardBuilder::screens($card),
            'state' => CardBuilder::state($card),
            'timezones' => config('surprise.timezones'),
            'steps' => SurpriseModules::steps($card->occasion),
        ]);
    }

    /** Enregistre la réponse d'un écran (appelé à chaque « Suivant » ou « Passer »). */
    public function update(Request $request, SurpriseCard $card): JsonResponse
    {
        abort_unless($card->isEditable(), 403);
        App::setLocale('fr');

        $valid = $request->validate([
            'step' => ['required', 'string', 'max:30'],
            'data' => ['nullable', 'array'],
            'skip' => ['boolean'],
        ]);

        CardBuilder::save($card, $valid['step'], $valid['data'] ?? [], $request->boolean('skip'));

        return response()->json(['state' => CardBuilder::state($card->load('media'))]);
    }
}
