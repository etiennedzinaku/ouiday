<?php

namespace App\Notifications;

use App\Enums\RsvpStatus;
use App\Models\Guest;
use App\Models\Wedding;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

/**
 * Récapitulatif du soir pour les mariés qui ont choisi un seul e-mail par
 * jour : les réponses et participations des dernières 24 heures.
 */
class DailyDigest extends Notification
{
    use Queueable;

    /**
     * @param  Collection<int, Guest>  $responses
     * @param  Collection<int, Guest>  $gifts
     */
    public function __construct(
        public Wedding $wedding,
        public Collection $responses,
        public Collection $gifts,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return filled($notifiable->email) ? ['mail'] : [];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $confirmed = $this->responses->where('rsvp_status', RsvpStatus::Confirme);
        $declined = $this->responses->where('rsvp_status', RsvpStatus::Decline);
        $stats = $this->wedding->stats();

        $mail = (new MailMessage)
            ->subject("Votre journée : {$this->responses->count()} nouvelle(s) réponse(s)")
            ->greeting('Bonsoir '.$this->wedding->couple_names.' !');

        if ($confirmed->isNotEmpty()) {
            $mail->line('✅ Ont confirmé : '.$confirmed->map(fn (Guest $g) => $g->display_name.($g->companions_count ? " (+{$g->companions_count})" : ''))->join(', ').'.');
        }
        if ($declined->isNotEmpty()) {
            $mail->line('Ne pourront pas venir : '.$declined->pluck('display_name')->join(', ').'.');
        }
        if ($this->gifts->isNotEmpty()) {
            $mail->line('💝 Ont participé à la cagnotte : '.$this->gifts->pluck('display_name')->join(', ').'.');
        }

        return $mail
            ->line("Au total : {$stats['confirmed']} confirmé(s), {$stats['pending']} en attente, {$stats['expected_people']} personnes attendues.")
            ->action('Ouvrir mon espace', route('couple.dashboard'))
            ->salutation('L\'équipe OuiDay');
    }
}
