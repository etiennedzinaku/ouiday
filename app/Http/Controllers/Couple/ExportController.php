<?php

namespace App\Http\Controllers\Couple;

use App\Exports\GuestsExport;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Export Excel des réponses des invités.
 */
class ExportController extends CoupleController
{
    public function __invoke(Request $request): BinaryFileResponse
    {
        $wedding = $this->wedding($request);
        $filename = 'invites-'.Str::slug($wedding->couple_names).'-'.now()->format('Y-m-d').'.xlsx';

        return Excel::download(new GuestsExport($wedding), $filename);
    }
}
