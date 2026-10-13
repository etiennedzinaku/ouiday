{{--
    Polices hébergées sur OuiDay (public/fonts) : aucune requête vers un
    serveur extérieur, plus rapide en 3G et sans dépendance à Google.
    Les @font-face sont écrits dans la page : le navigateur ne télécharge
    que les fichiers de police réellement utilisés.
    Usage : @include('partials.fonts', ['set' => 'brand'])
--}}
@once("fonts-{$set}")
<style>{!! file_get_contents(public_path("fonts/{$set}.css")) !!}</style>
@endonce
