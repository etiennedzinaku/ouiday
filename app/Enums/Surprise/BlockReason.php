<?php

namespace App\Enums\Surprise;

/** Raison du blocage d'un numéro. */
enum BlockReason: string
{
    case TooManyRejections = 'too_many_rejections';
    case Manual = 'manual';
}
