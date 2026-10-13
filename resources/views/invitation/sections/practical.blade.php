{{-- 6. Bon à savoir. --}}
@if ($wedding->hasPracticalInfo())
    <section class="paper practical" data-reveal="up">
        <div class="band"></div>
        <p class="eyebrow">{{ __('Bon à savoir') }}</p>
        <h2>{{ __('Infos pratiques') }}</h2>
        @include($theme->view('divider'))
        @if ($wedding->practical_info)
            <ul class="info-list">
                @foreach (preg_split('/\R+/', trim($wedding->practical_info)) as $line)
                    {{-- Puces retirées caractère par caractère (ltrim couperait les emojis en octets). --}}
                    <li>{{ preg_replace('/^[\s\-•*]+/u', '', $line) }}</li>
                @endforeach
            </ul>
        @endif
        @if ($wedding->protocol_phone)
            <a class="btn-whatsapp" href="https://wa.me/{{ \App\Support\PhoneNumber::forWhatsApp($wedding->protocol_phone) }}?text={{ rawurlencode(__('Bonjour, je suis :name, invité(e) au mariage de :couple.', ['name' => $guest->display_name, 'couple' => $couple])) }}" target="_blank" rel="noopener noreferrer">
                @include('invitation.partials.whatsapp-icon')
                {{ __('Écrire au protocole') }}{{ $wedding->protocol_name ? ' ('.$wedding->protocol_name.')' : '' }}
            </a>
        @endif
    </section>
@endif
