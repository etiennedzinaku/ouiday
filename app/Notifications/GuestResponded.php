<?php

namespace App\Notifications;

use App\Enums\NotifyMode;
use App\Enums\RsvpStatus;
use App\Models\Guest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * « 🎉 Afi vient de confirmer avec 2 accompagnants » : envoyée aux mariés
 * (et à leur organisateur) à chaque réponse d'un invité.
 */
class GuestResponded extends Notification
{
    use Queueable;

    public function __construct(public Guest $guest) {}

    /**
     * Toujours dans l'espace (cloche) ; par e-mail si les mariés ont choisi
     * « à chaque réponse ».
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $channels = ['database'];

        if ($this->guest->wedding->notify_mode === NotifyMode::Instant && filled($notifiable->email)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $wedding = $this->guest->wedding;
        $mail = (new MailMessage)
            ->subject($this->headline())
            ->greeting($this->guest->rsvp_status === RsvpStatus::Confirme ? 'Bonne nouvelle !' : 'Une réponse est arrivée')
            ->line($this->sentence());

        if ($this->guest->message_to_couple) {
            $mail->line('Son mot pour vous : « '.$this->guest->message_to_couple.' »');
        }

        $stats = $wedding->stats();

        return $mail
            ->line("À ce jour : {$stats['confirmed']} confirmé(s), {$stats['declined']} décliné(s), {$stats['pending']} en attente — {$stats['expected_people']} personnes attendues.")
            ->action('Voir mes invités', route('couple.guests.index'))
            ->salutation('L\'équipe OuiDay');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => $this->guest->rsvp_status === RsvpStatus::Confirme ? 'confirme' : 'decline',
            'wedding_id' => $this->guest->wedding_id,
            'guest_id' => $this->guest->id,
            'title' => $this->headline(),
            'body' => $this->guest->message_to_couple,
        ];
    }

    private function headline(): string
    {
        $name = $this->guest->display_name;

        if ($this->guest->rsvp_status !== RsvpStatus::Confirme) {
            return "{$name} ne pourra pas venir";
        }

        $n = $this->guest->companions_count;

        return "🎉 {$name} vient de confirmer".($n > 0 ? " avec {$n} accompagnant".($n > 1 ? 's' : '') : '');
    }

    private function sentence(): string
    {
        $wedding = $this->guest->wedding;

        if ($this->guest->rsvp_status !== RsvpStatus::Confirme) {
            return "{$this->guest->display_name} a répondu à votre invitation : malheureusement, il/elle ne pourra pas être présent(e) au mariage de {$wedding->couple_names}.";
        }

        $events = $this->guest->attendingEvents()->pluck('title');
        $where = $events->isNotEmpty() ? ' ('.$events->join(', ', ' et ').')' : '';

        return "{$this->guest->display_name} sera présent(e) au mariage de {$wedding->couple_names}{$where}.";
    }
}
