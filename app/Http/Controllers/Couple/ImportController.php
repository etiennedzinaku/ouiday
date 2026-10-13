<?php

namespace App\Http\Controllers\Couple;

use App\Exports\GuestTemplateExport;
use App\Imports\GuestsImport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Import de la liste d'invités depuis un fichier Excel ou CSV.
 */
class ImportController extends CoupleController
{
    public function create(Request $request): View
    {
        return view('couple.guests.import', ['wedding' => $this->wedding($request)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $wedding = $this->wedding($request);

        $data = $request->validate([
            'file' => ['required', 'file', 'max:5120', 'mimes:xlsx,xls,csv,txt'],
            'events' => ['array'],
            'events.*' => ['integer', Rule::exists('events', 'id')->where('wedding_id', $wedding->id)],
        ], [
            'file.required' => 'Choisissez un fichier Excel ou CSV.',
            'file.mimes' => 'Le fichier doit être au format Excel (.xlsx, .xls) ou CSV.',
            'file.max' => 'Le fichier ne doit pas dépasser 5 Mo.',
        ]);

        $import = new GuestsImport($wedding, $data['events'] ?? []);
        Excel::import($import, $request->file('file'));

        return redirect()->route('couple.guests.index')->with('import', [
            'created' => $import->created,
            'skipped' => $import->skipped,
            'over_limit' => $import->overLimit,
            'errors' => array_slice($import->errors, 0, 20),
            'error_count' => count($import->errors),
        ]);
    }

    /** Modèle Excel à remplir. */
    public function template(Request $request): BinaryFileResponse
    {
        $this->wedding($request);

        return Excel::download(new GuestTemplateExport, 'modele-invites-ouiday.xlsx');
    }
}
