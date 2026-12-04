<?php

namespace App\Http\Controllers\Couple;

use App\Enums\RsvpStatus;
use App\Models\Guest;
use App\Models\Wedding;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Le jour J en direct, sur le téléphone des mariés : « 142 / 180 arrivés »,
 * les dernières arrivées et le remplissage de chaque table. Les chiffres se
 * mettent à jour tout seuls pendant que l'accueil scanne.
 */
class LiveController extends CoupleController
{
    public function show(Request $request): View
    {
        $wedding = $this->wedding($request);

        return view('couple.live', [
            'wedding' => $wedding,
            'initial' => $this->snapshot($wedding),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        return response()->json($this->snapshot($this->wedding($request)))
            ->header('Cache-Control', 'no-store');
    }

    /**
     * @return array{stats: array<string, int>, arrivals: list<array<string, mixed>>, tables: list<array<string, mixed>>, missing: int, updated_at: string}
     */
    private function snapshot(Wedding $wedding): array
    {
        $arrivals = $wedding->guests()
            ->real()
            ->whereNotNull('checked_in_at')
            ->latest('checked_in_at')
            ->limit(12)
            ->get()
            ->map(fn (Guest $g) => [
                'name' => $g->display_name,
                'people' => $g->checked_in_people,
                'table' => $g->table_name,
                'at' => $g->checked_in_at->format('H\hi'),
            ])
            ->all();

        // Remplissage par table : personnes arrivées / attendues.
        $tables = $wedding->guests()
            ->real()
            ->where('rsvp_status', RsvpStatus::Confirme)
            ->whereNotNull('table_name')
            ->toBase()
            ->groupBy('table_name')
            ->select('table_name')
            ->selectRaw('SUM(1 + companions_count) as expected')
            ->selectRaw('COALESCE(SUM(checked_in_people), 0) as arrived')
            ->orderBy('table_name')
            ->get()
            ->map(fn ($row) => [
                'name' => $row->table_name,
                'expected' => (int) $row->expected,
                'arrived' => (int) $row->arrived,
            ])
            ->all();

        return [
            'stats' => $wedding->checkinStats(),
            'arrivals' => $arrivals,
            'tables' => $tables,
            // Invités confirmés pas encore arrivés.
            'missing' => $wedding->guests()->real()->where('rsvp_status', RsvpStatus::Confirme)->whereNull('checked_in_at')->count(),
            'updated_at' => now()->format('H\hi'),
        ];
    }
}
