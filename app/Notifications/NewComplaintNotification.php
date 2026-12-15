<?php

namespace App\Notifications;

use App\Models\Complaint;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewComplaintNotification extends Notification
{
    use Queueable;

    public function __construct(public Complaint $complaint) {}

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
            ->subject("[Aduan Baharu] #{$this->complaint->ticket_number} - {$this->complaint->title}")
            ->greeting("Salam & Salam Sejahtera {$notifiable->name},")
            ->line("Satu aduan baharu telah dihantar kepada unit anda ({$this->complaint->unit->name}):")
            ->line("**No. Tiket:** #{$this->complaint->ticket_number}")
            ->line("**Tajuk:** {$this->complaint->title}")
            ->line("**Pengadu:** {$this->complaint->user->name}")
            ->line("**Keutamaan:** {$this->complaint->priority}")
            ->line("**Kategori:** {$this->complaint->category}")
            ->line("**Keterangan:** {$this->complaint->description}")
            ->action('Semak & Tindak Balas Aduan', route('admin.complaints'))
            ->line('Terima kasih atas keprihatinan anda.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Aduan Baharu Diterima',
            'message' => "Aduan #{$this->complaint->ticket_number} ({$this->complaint->title}) memerlukan tindakan unit anda.",
            'type' => 'complaint',
            'ticket_number' => $this->complaint->ticket_number,
            'url' => route('admin.complaints'),
        ];
    }
}
