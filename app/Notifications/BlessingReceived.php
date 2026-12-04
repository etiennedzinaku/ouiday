<?php

namespace App\Notifications;

use App\Enums\NotifyMode;
use App\Models\Guest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Un invité a laissé une bénédiction vocale aux mariés.
 */
class BlessingReceived extends Notification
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
        return (new MailMessage)
            ->subject($this->headline())
            ->greeting('Une voix pour vous 🎙️')
            ->line($this->headline().'.')
            ->action('Ouvrir mon espace', route('couple.dashboard'))
            ->salutation('L\'équipe OuiDay');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'benediction',
            'wedding_id' => $this->guest->wedding_id,
            'guest_id' => $this->guest->id,
            'title' => $this->headline(),
        ];
    }

    private function headline(): string
    {
        return "{$this->guest->display_name} vous a laissé une bénédiction vocale";
    }
}
