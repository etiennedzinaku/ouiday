<?php

namespace App\Exports;

use App\Enums\RsvpStatus;
use App\Models\Event;
use App\Models\Guest;
use App\Models\Wedding;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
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
    /** @var Collection<int, Event> */
    private Collection $events;

    public function __construct(private Wedding $wedding)
    {
        $this->events = $wedding->events()->get();
    }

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

    /**
     * Une colonne par événement (« Oui », « Non », « En attente » ou vide si
     * non convié) : le traiteur de chaque moment a son propre compte.
     */
    public function headings(): array
    {
        return [
            'Nom complet', 'Nom affiché', 'Téléphone', 'Réponse', 'Accompagnants', 'Prénoms des accompagnants',
            'Personnes attendues', 'Table',
            ...$this->events->map(fn (Event $event) => $event->title.' ('.$event->starts_at->format('d/m').')')->all(),
            'Message aux mariés', 'Cagnotte', 'Langue',
            'Invitation envoyée le', 'Relancé le', 'Ouverte le', 'Répondu le', 'Arrivé(e) à', 'Lien de l\'invitation',
        ];
    }

    /** @param  Guest  $guest */
    public function map($guest): array
    {
        $date = fn ($value) => $value?->format('d/m/Y H:i') ?? '';
        $answers = $guest->events->mapWithKeys(fn (Event $event) => [$event->id => match ($event->pivot->rsvp_status) {
            RsvpStatus::Confirme->value => 'Oui',
            RsvpStatus::Decline->value => 'Non',
            default => 'En attente',
        }]);

        return [
            $guest->full_name,
            $guest->display_name,
            $guest->phone ?? '',
            $guest->rsvp_status->label(),
            $guest->rsvp_status === RsvpStatus::Confirme ? $guest->companions_count : '',
            collect($guest->companion_names)->filter()->join(', '),
            $guest->expected_people,
            $guest->table_name ?? '',
            ...$this->events->map(fn (Event $event) => $answers->get($event->id, ''))->all(),
            $guest->message_to_couple ?? '',
            $guest->gift_declared_at ? trim('Oui '.($guest->gift_amount ? number_format($guest->gift_amount, 0, ',', ' ').' FCFA' : '')) : '',
            $guest->locale === 'en' ? 'Anglais' : 'Français',
            $date($guest->invitation_sent_at),
            $date($guest->reminder_sent_at),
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
