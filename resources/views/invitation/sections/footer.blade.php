{{-- 10. Signature. --}}
<footer class="footer" data-reveal="up">
    @include($theme->view('corner'), ['class' => 'corner--bl'])
    @include($theme->view('corner'), ['class' => 'corner--br'])
    <p class="eyebrow">Avec tout notre amour</p>
    <p class="script footer-names">{{ $couple }}</p>
    @include($theme->view('divider'))
    <p class="made">Invitation créée avec <a href="{{ url('/') }}">OuiDay</a></p>
</footer>
