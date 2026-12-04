<?php

namespace App\Notifications;

use App\Models\Guest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Un lien d'invitation a été ouvert sur plusieurs téléphones différents :
 * il a probablement été transféré. Les mariés peuvent générer un nouveau
 * lien (l'ancien et son QR code ne fonctionneront plus).
 */
class SharedLinkSuspected extends Notification
{
    use Queueable;

    public function __construct(public Guest $guest) {}

    /**
     * Alerte de sécurité : toujours par e-mail, quel que soit le réglage.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return filled($notifiable->email) ? ['database', 'mail'] : ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("⚠️ L'invitation de {$this->guest->display_name} a peut-être été transférée")
            ->greeting('Un lien circule ?')
            ->line("L'invitation personnelle de {$this->guest->display_name} a été ouverte sur {$this->guest->devicesCount()} téléphones différents.")
            ->line('C\'est parfois normal (un couple qui l\'ouvre chacun de son côté), mais cela peut aussi vouloir dire que le lien a été transféré sur WhatsApp.')
            ->line('Si vous avez un doute, écrivez à l\'équipe OuiDay : nous générons un nouveau lien, et l\'ancien lien et l\'ancien QR code ne fonctionneront plus.')
            ->action('Voir les invitations concernées', route('couple.guests.index', ['filtre' => 'transfere']))
            ->salutation('L\'équipe OuiDay');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'alerte',
            'wedding_id' => $this->guest->wedding_id,
            'guest_id' => $this->guest->id,
            'title' => "L'invitation de {$this->guest->display_name} a été ouverte sur {$this->guest->devicesCount()} téléphones",
            'body' => 'Elle a peut-être été transférée. En cas de doute, l\'équipe OuiDay peut générer un nouveau lien.',
        ];
    }
}
