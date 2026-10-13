{{--
    L'ouverture, propre à chaque gabarit : enveloppe, pagne, tissu, rideau
    de nuit, porte en arc ou simple couverture. Toutes partagent le même
    contrat avec le script : un écran [data-envelope-screen] et un bouton
    [data-envelope] qui reçoit la classe « is-open » au toucher.
--}}
@include('invitation.structures.'.$structure->value.'.opening')
