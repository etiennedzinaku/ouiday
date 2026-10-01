<?php

namespace App\Exports;

use App\Enums\RsvpStatus;
use App\Models\Guest;
use App\Models\Wedding;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Export Excel de la liste des invités et de leurs réponses.
 *
 * Toutes les cellules sont écrites en texte (StringValueBinder) : un message
 * d'invité commençant par « = » ne sera jamais interprété comme une formule.
 */
class GuestsExport extends StringValueBinder implements FromQuery, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithMapping, WithStyles, WithTitle
{
    public function __construct(private Wedding $wedding) {}

    public function query(): Builder
    {
        return Guest::query()
            ->where('wedding_id', $this->wedding->id)
            ->with('events:id,title')
            ->orderBy('display_name');
    }

    public function title(): string
    {
        return 'Invités';
    }

    public function headings(): array
    {
        return [
            'Nom complet', 'Nom affiché', 'Téléphone', 'Réponse', 'Accompagnants',
            'Personnes attendues', 'Table', 'Événements', 'Message aux mariés',
            'Invitation envoyée le', 'Ouverte le', 'Répondu le', 'Arrivé(e) à', 'Lien de l\'invitation',
        ];
    }

    /** @param  Guest  $guest */
    public function map($guest): array
    {
        $date = fn ($value) => $value?->format('d/m/Y H:i') ?? '';

        return [
            $guest->full_name,
            $guest->display_name,
            $guest->phone ?? '',
            $guest->rsvp_status->label(),
            $guest->rsvp_status === RsvpStatus::Confirme ? $guest->companions_count : '',
            $guest->expected_people,
            $guest->table_name ?? '',
            $guest->events->pluck('title')->join(', '),
            $guest->message_to_couple ?? '',
            $date($guest->invitation_sent_at),
            $date($guest->invitation_opened_at),
            $date($guest->responded_at),
            $date($guest->checked_in_at),
            $guest->invitation_url,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->freezePane('A2');

        return [1 => ['font' => ['bold' => true]]];
    }
}
