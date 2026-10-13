{{-- 1. L'annonce : sa construction dépend du gabarit du thème (invitation/structures/{gabarit}/hero). --}}
@include('invitation.structures.'.$structure->value.'.hero')
