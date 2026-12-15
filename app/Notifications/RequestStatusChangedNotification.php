<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RequestStatusChangedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $title,
        public string $message,
        public string $url,
        public string $status
    ) {}

    public function via(object $notifiable): array
    {
        if (method_exists($notifiable, 'wantsSystemNotifications') && ! $notifiable->wantsSystemNotifications()) {
            return [];
        }

        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("[Kemaskini Status] - {$this->title}")
            ->greeting("Salam & Salam Sejahtera {$notifiable->name},")
            ->line($this->message)
            ->line('**Status Terkini:** '.strtoupper($this->status))
            ->action('Lihat Detail Permohonan', $this->url)
            ->line('Terima kasih.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'status' => $this->status,
            'type' => 'status_update',
            'url' => $this->url,
        ];
    }
}
