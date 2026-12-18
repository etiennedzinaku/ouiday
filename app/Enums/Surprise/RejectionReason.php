<?php

namespace App\Enums\Surprise;

/** Motif du refus d'un paiement. */
enum RejectionReason: string
{
    /** Le client peut corriger son ID. */
    case IdNotFound = 'id_not_found';

    /** Le client voit le montant reçu et ce qui manque. */
    case WrongAmount = 'wrong_amount';

    /** ID déjà utilisé : refus automatique. */
    case DuplicateId = 'duplicate_id';

    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::IdNotFound => 'ID de transaction introuvable',
            self::WrongAmount => 'Montant incorrect',
            self::DuplicateId => 'ID de transaction déjà utilisé',
            self::Other => 'Autre motif',
        };
    }
}
