<?php

namespace App\Http\Controllers\Couple;

use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Les mots laissés par les invités dans leur réponse.
 */
class MessageController extends CoupleController
{
    public function __invoke(Request $request): View
    {
        $wedding = $this->wedding($request);

        $messages = $wedding->guests()
            ->real()
            ->whereNotNull('message_to_couple')
            ->latest('responded_at')
            ->paginate(20);

        return view('couple.messages', compact('wedding', 'messages'));
    }
}
