<?php

namespace App\Http\Controllers\Couple;

use App\Enums\RsvpStatus;
use App\Models\Guest;
use App\Models\SeatingTable;
use App\Models\Wedding;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Plan de tables visuel : le couple place ses tables dans la salle et y
 * glisse ses invités. L'invité voit ensuite « Votre table : Baobab, à
 * gauche de l'estrade » sur son invitation, et l'accueil l'annonce au scan.
 */
class SeatingController extends CoupleController
{
    public function index(Request $request): View
    {
        $wedding = $this->wedding($request);
        $this->createMissingTables($wedding);

        $guests = $wedding->guests()
            ->orderBy('display_name')
            ->get(['id', 'display_name', 'full_name', 'table_name', 'rsvp_status', 'companions_count', 'max_companions']);

        return view('couple.seating', [
            'wedding' => $wedding,
            'tables' => $wedding->seatingTables()->get()->map(fn (SeatingTable $t) => $this->tablePayload($t))->values(),
            'guests' => $guests->map(fn (Guest $g) => $this->guestPayload($g))->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $wedding = $this->wedding($request);
        $data = $this->validated($request, $wedding);

        // Nouvelle table posée en décalé, pour ne pas recouvrir la précédente.
        $count = $wedding->seatingTables()->count();
        $table = $wedding->seatingTables()->create($data + [
            'pos_x' => 150 + ($count % 4) * 233,
            'pos_y' => 180 + (intdiv($count, 4) % 4) * 210,
        ]);

        if ($request->expectsJson()) {
            return response()->json(['table' => $this->tablePayload($table)], 201);
        }

        return back()->with('status', "Table « {$table->name} » ajoutée.");
    }

    public function update(Request $request, SeatingTable $table): JsonResponse|RedirectResponse
    {
        $wedding = $this->wedding($request);
        $this->tableOf($wedding, $table);
        $data = $this->validated($request, $wedding, $table);

        DB::transaction(function () use ($wedding, $table, $data) {
            // Renommer la table renomme aussi la table de ses invités.
            if ($data['name'] !== $table->name) {
                $wedding->guests()->where('table_name', $table->name)->update(['table_name' => $data['name']]);
            }
            $table->update($data);
        });

        if ($request->expectsJson()) {
            return response()->json(['table' => $this->tablePayload($table->fresh())]);
        }

        return back()->with('status', 'Table mise à jour.');
    }

    /** Déplacement sur le plan (glisser-déposer), en millièmes de la salle. */
    public function move(Request $request, SeatingTable $table): JsonResponse
    {
        $wedding = $this->wedding($request);
        $this->tableOf($wedding, $table);

        $data = $request->validate([
            'pos_x' => ['required', 'integer', 'min:0', 'max:1000'],
            'pos_y' => ['required', 'integer', 'min:0', 'max:1000'],
        ]);

        $table->update($data);

        return response()->json(['ok' => true]);
    }

    /** Supprimer une table : ses invités redeviennent « sans table ». */
    public function destroy(Request $request, SeatingTable $table): JsonResponse|RedirectResponse
    {
        $wedding = $this->wedding($request);
        $this->tableOf($wedding, $table);

        DB::transaction(function () use ($wedding, $table) {
            $wedding->guests()->where('table_name', $table->name)->update(['table_name' => null]);
            $table->delete();
        });

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('status', 'Table supprimée.');
    }

    /** Placer un invité à une table (ou le retirer de sa table). */
    public function assign(Request $request, Guest $guest): JsonResponse
    {
        $wedding = $this->wedding($request);
        $this->guestOf($wedding, $guest);

        $data = $request->validate([
            'table_id' => ['nullable', 'integer', Rule::exists('seating_tables', 'id')->where('wedding_id', $wedding->id)],
        ]);

        $table = isset($data['table_id']) ? $wedding->seatingTables()->find($data['table_id']) : null;
        $guest->update(['table_name' => $table?->name]);

        return response()->json(['guest' => $this->guestPayload($guest)]);
    }

    /**
     * Tables saisies sur les invités (formulaire, import Excel) mais pas
     * encore sur le plan : on les ajoute pour que tout invité ait sa place.
     */
    private function createMissingTables(Wedding $wedding): void
    {
        $existing = $wedding->seatingTables()->pluck('name')->map(fn ($n) => mb_strtolower($n));
        $missing = $wedding->guests()->whereNotNull('table_name')->where('table_name', '!=', '')
            ->distinct()->orderBy('table_name')->pluck('table_name')
            ->reject(fn ($name) => $existing->contains(mb_strtolower($name)));

        $count = $existing->count();
        foreach ($missing as $name) {
            $wedding->seatingTables()->create([
                'name' => $name,
                'pos_x' => 150 + ($count % 4) * 233,
                'pos_y' => 180 + (intdiv($count, 4) % 4) * 210,
            ]);
            $count++;
        }
    }

    private function validated(Request $request, Wedding $wedding, ?SeatingTable $table = null): array
    {
        return $request->validate([
            'name' => [
                'required', 'string', 'max:60',
                Rule::unique('seating_tables', 'name')->where('wedding_id', $wedding->id)->ignore($table?->id),
            ],
            'capacity' => ['required', 'integer', 'min:1', 'max:60'],
            'shape' => ['required', Rule::in(array_keys(SeatingTable::SHAPES))],
            'location_hint' => ['nullable', 'string', 'max:120'],
        ], [
            'name.unique' => 'Une table porte déjà ce nom.',
        ], [
            'name' => 'nom de la table', 'capacity' => 'nombre de places', 'location_hint' => 'repère',
        ]);
    }

    private function tableOf(Wedding $wedding, SeatingTable $table): void
    {
        abort_unless($table->wedding_id === $wedding->id, 404);
    }

    /** @return array<string, mixed> */
    private function tablePayload(SeatingTable $table): array
    {
        return [
            'id' => $table->id,
            'name' => $table->name,
            'capacity' => $table->capacity,
            'shape' => $table->shape,
            'x' => $table->pos_x,
            'y' => $table->pos_y,
            'hint' => $table->location_hint,
            'updateUrl' => route('couple.seating.update', $table),
            'moveUrl' => route('couple.seating.move', $table),
            'deleteUrl' => route('couple.seating.destroy', $table),
        ];
    }

    /** @return array<string, mixed> */
    private function guestPayload(Guest $guest): array
    {
        $declined = $guest->rsvp_status === RsvpStatus::Decline;

        return [
            'id' => $guest->id,
            'name' => $guest->display_name,
            'fullName' => $guest->full_name,
            'table' => $guest->table_name,
            'status' => $guest->rsvp_status->value,
            // Places occupées : confirmés avec leurs accompagnants ; en attente, le maximum possible.
            'seats' => $declined ? 0 : 1 + ($guest->rsvp_status === RsvpStatus::Confirme ? $guest->companions_count : $guest->max_companions),
            'assignUrl' => route('couple.seating.assign', $guest),
        ];
    }
}
