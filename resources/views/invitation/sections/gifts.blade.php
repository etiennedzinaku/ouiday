{{-- 9. Contributions : cartes dorées, et « J'ai participé » pour que les mariés sachent qui remercier. --}}
@if (count($accounts))
    <section class="wrap gifts" id="cadeaux" data-reveal="up">
        <div class="section-head">
            <p class="eyebrow">{{ __('Pour ceux qui le souhaitent') }}</p>
            <h2 class="section-title script">{{ __('Contribuer à notre foyer') }}</h2>
            <p class="gift-message">{{ $wedding->gift_message ?: __('Votre présence est notre plus beau cadeau. Pour ceux qui souhaitent néanmoins nous gâter, voici nos numéros.') }}</p>
        </div>
        <div class="cards">
            @foreach ($accounts as $account)
                <div class="gold-card" data-reveal="{{ $loop->odd ? 'left' : 'right' }}">
                    <div class="gold-card-top">
                        <span class="operator">{{ $account['operator'] ?? 'Mobile Money' }}</span>
                        <span class="chip" aria-hidden="true"></span>
                    </div>
                    <p class="number">{{ \App\Support\PhoneNumber::format($account['number']) }}</p>
                    <div class="gold-card-bottom">
                        <span class="holder">{{ $account['name'] ?? $couple }}</span>
                        <button type="button" class="btn-copy" data-copied="{{ __('Copié ✓') }}" data-copy="{{ preg_replace('/^\+228/', '', \App\Support\PhoneNumber::normalize($account['number'])) }}">{{ __('Copier') }}</button>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- « J'ai participé » : les mariés sont prévenus et savent qui remercier. --}}
        <div class="gift-declare">
            @if ($giftSaved || $guest->gift_declared_at)
                <p class="gift-thanks">
                    <span aria-hidden="true">💛</span>
                    {{ $giftSaved ? __('Merci ! Les mariés sont prévenus de votre geste.') : __('Vous avez signalé votre participation. Merci pour votre générosité !') }}
                </p>
            @else
                <details>
                    <summary class="btn-link">{{ __('J\'ai participé, je préviens les mariés') }}</summary>
                    <form method="POST" action="{{ route('invitation.gift', $guest->token) }}" class="gift-form">
                        @csrf
                        <label class="label" for="gift_amount">{{ __('Montant (facultatif)') }}</label>
                        <div class="gift-amount">
                            <input id="gift_amount" type="number" name="gift_amount" min="0" step="500" inputmode="numeric" placeholder="10 000">
                            <span>FCFA</span>
                        </div>
                        <label class="label" for="gift_note">{{ __('Un petit mot (facultatif)') }}</label>
                        <textarea id="gift_note" name="gift_note" maxlength="300" rows="2" placeholder="{{ __('Pour votre nouveau foyer…') }}"></textarea>
                        <button type="submit" class="btn-primary" @disabled($preview ?? false)>{{ __('Prévenir les mariés') }}</button>
                        <p class="help">{{ __('Le paiement se fait par Mobile Money sur les numéros ci-dessus ; ce formulaire sert seulement à prévenir les mariés.') }}</p>
                    </form>
                </details>
            @endif
        </div>
    </section>
@endif
