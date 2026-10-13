{{-- Album photo partagé : les photos des invités, et l'envoi des siennes. --}}
@if ($wedding->album_enabled)
    <section class="paper album" id="album" data-reveal="up">
        <div class="band"></div>
        <p class="eyebrow">{{ __('L\'album des invités') }}</p>
        <h2>{{ __('Partagez vos photos') }}</h2>
        @include($theme->view('divider'))

        @if (session('album_saved'))
            <p class="table-badge">{{ trans_choice('{1} Merci ! Votre photo est dans l\'album.|[2,*] Merci ! Vos :count photos sont dans l\'album.', session('album_saved'), ['count' => session('album_saved')]) }}</p>
        @endif

        @if ($photos->isNotEmpty())
            <div class="album-grid">
                @foreach ($photos->take(12) as $photo)
                    <a href="{{ $photo->url }}" target="_blank" rel="noopener">
                        <img src="{{ $photo->url }}" alt="{{ __('Photo de :name', ['name' => $photo->author_name ?? __('un invité')]) }}" loading="lazy">
                    </a>
                @endforeach
            </div>
            @if ($photos->count() > 12)
                <a class="btn-link" href="{{ $wedding->album_url }}" target="_blank" rel="noopener">{{ __('Voir les :count photos', ['count' => $photos->count()]) }}</a>
            @endif
        @else
            <p class="help">{{ __('Soyez le premier à partager une photo !') }}</p>
        @endif

        <form method="POST" action="{{ route('invitation.photos', $guest->token) }}" enctype="multipart/form-data" class="album-form"
              onsubmit="var b = this.querySelector('[type=submit]'); b.disabled = true; b.textContent = b.getAttribute('data-sending');">
            @csrf
            <label class="album-pick">
                <input type="file" name="photos[]" accept="image/*" multiple required
                       onchange="this.nextElementSibling.textContent = this.files.length ? this.files.length + ' ' + @js(__('photo(s) choisie(s)')) : @js(__('Choisir des photos'))">
                <span>{{ __('Choisir des photos') }}</span>
            </label>
            @error('photos')<p class="errors" role="alert">{{ $message }}</p>@enderror
            @error('photos.*')<p class="errors" role="alert">{{ $message }}</p>@enderror
            <button type="submit" class="btn-primary" data-sending="{{ __('Envoi en cours…') }}" @disabled($preview ?? false)>{{ __('Ajouter à l\'album') }}</button>
            <p class="help">{{ __('10 photos maximum par envoi.') }}</p>
        </form>
    </section>
@endif
