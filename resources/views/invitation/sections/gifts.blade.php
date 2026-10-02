{{-- 9. Contributions : cartes dorées. --}}
@if (count($accounts))
    <section class="wrap gifts" data-reveal="up">
        <div class="section-head">
            <p class="eyebrow">Pour ceux qui le souhaitent</p>
            <h2 class="section-title script">Contribuer à notre foyer</h2>
            <p class="gift-message">{{ $wedding->gift_message ?: 'Votre présence est notre plus beau cadeau. Pour ceux qui souhaitent néanmoins nous gâter, voici nos numéros.' }}</p>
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
                        <button type="button" class="btn-copy" data-copy="{{ preg_replace('/^\+228/', '', \App\Support\PhoneNumber::normalize($account['number'])) }}">Copier</button>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
@endif
