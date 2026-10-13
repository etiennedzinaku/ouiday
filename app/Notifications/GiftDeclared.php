<?php

namespace App\Notifications;

use App\Enums\NotifyMode;
use App\Models\Guest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Un invité indique avoir participé à la cagnotte Mobile Money :
 * les mariés savent qui remercier.
 */
class GiftDeclared extends Notification
{
    use Queueable;

    public function __construct(public Guest $guest) {}

    /**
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
        $mail = (new MailMessage)
            ->subject($this->headline())
            ->greeting('Un geste pour vous 💝')
            ->line($this->headline().'.');

        if ($this->guest->gift_note) {
            $mail->line('Son message : « '.$this->guest->gift_note.' »');
        }

        return $mail
            ->line('Pensez à vérifier la réception sur votre compte Mobile Money.')
            ->action('Voir la cagnotte', route('couple.gifts'))
            ->salutation('L\'équipe OuiDay');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'cadeau',
            'wedding_id' => $this->guest->wedding_id,
            'guest_id' => $this->guest->id,
            'title' => $this->headline(),
            'body' => $this->guest->gift_note,
        ];
    }

    private function headline(): string
    {
        $amount = $this->guest->gift_amount
            ? ' ('.number_format($this->guest->gift_amount, 0, ',', ' ').' FCFA)'
            : '';

        return "{$this->guest->display_name} a participé à votre cagnotte{$amount}";
    }
}
