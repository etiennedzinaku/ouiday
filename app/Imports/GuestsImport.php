<?php

namespace App\Imports;

use App\Models\Wedding;
use App\Support\PhoneNumber;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Import de la liste d'invités depuis Excel ou CSV.
 *
 * Colonnes attendues (1re ligne) : nom, nom_affiché, téléphone,
 * accompagnants_max ; « table » est facultative. Les en-têtes sont
 * reconnus avec ou sans accents ni majuscules.
 *
 * Les doublons (même téléphone, ou même nom sans téléphone) sont ignorés,
 * pour pouvoir réimporter un fichier complété sans tout dupliquer.
 */
class GuestsImport implements ToCollection, WithHeadingRow
{
    public int $created = 0;

    public int $skipped = 0;

    /** Lignes non importées car la formule est complète. */
    public int $overLimit = 0;

    /** @var array<int, string> erreurs lisibles, par ligne */
    public array $errors = [];

    /**
     * @param  array<int, int>  $eventIds  événements auxquels convier les invités importés
     */
    public function __construct(private Wedding $wedding, private array $eventIds) {}

    public function collection(Collection $rows): void
    {
        $existingPhones = $this->wedding->guests()->whereNotNull('phone')->pluck('phone')->flip();
        $existingNames = $this->wedding->guests()->pluck('full_name')->map(fn ($n) => Str::lower(trim($n)))->flip();

        // Places restantes dans la formule (null = illimité).
        $remaining = $this->wedding->remainingGuestSlots();

        DB::transaction(function () use ($rows, $existingPhones, $existingNames, &$remaining) {
            foreach ($rows as $index => $row) {
                $line = $index + 2; // +1 pour l'en-tête, +1 car Excel commence à 1
                $row = $this->normalizeKeys($row->toArray());

                $fullName = trim((string) ($row['nom'] ?? ''));
                if ($fullName === '' && collect($row)->filter(fn ($v) => filled($v))->isEmpty()) {
                    continue; // ligne vide
                }
                if ($fullName === '') {
                    $this->errors[] = "Ligne {$line} : le nom est obligatoire.";

                    continue;
                }

                $phone = PhoneNumber::normalize(isset($row['telephone']) ? (string) $row['telephone'] : null);
                if ($phone !== null && (strlen($phone) < 9 || strlen($phone) > 16)) {
                    $this->errors[] = "Ligne {$line} ({$fullName}) : numéro de téléphone invalide.";

                    continue;
                }

                $companions = $row['accompagnants_max'] ?? 0;
                if ($companions === null || $companions === '') {
                    $companions = 0;
                }
                if (! is_numeric($companions) || $companions < 0 || $companions > 20) {
                    $this->errors[] = "Ligne {$line} ({$fullName}) : « accompagnants_max » doit être un nombre entre 0 et 20.";

                    continue;
                }

                // Doublons : même téléphone, ou même nom quand il n'y a pas de téléphone.
                if (($phone && $existingPhones->has($phone)) || (! $phone && $existingNames->has(Str::lower($fullName)))) {
                    $this->skipped++;

                    continue;
                }

                if ($remaining === 0) {
                    $this->overLimit++;

                    continue;
                }

                $guest = $this->wedding->guests()->create([
                    'full_name' => Str::limit($fullName, 150, ''),
                    'display_name' => Str::limit(trim((string) ($row['nom_affiche'] ?? '')) ?: $fullName, 150, ''),
                    'phone' => $phone,
                    'max_companions' => (int) $companions,
                    'table_name' => filled($row['table'] ?? null) ? Str::limit(trim((string) $row['table']), 60, '') : null,
                ]);
                $guest->events()->sync($this->eventIds);

                if ($phone) {
                    $existingPhones[$phone] = true;
                }
                $existingNames[Str::lower($fullName)] = true;
                $this->created++;

                if ($remaining !== null) {
                    $remaining--;
                }
            }
        });
    }

    /**
     * « Nom affiché », « nom_affiché », « NOM AFFICHE » → « nom_affiche ».
     */
    private function normalizeKeys(array $row): array
    {
        return collect($row)->mapWithKeys(fn ($value, $key) => [
            Str::of((string) $key)->ascii()->lower()->replaceMatches('/[^a-z0-9]+/', '_')->trim('_')->value() => $value,
        ])->all();
    }
}
