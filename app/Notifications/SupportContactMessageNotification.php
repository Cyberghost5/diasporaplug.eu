<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SupportContactMessageNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $senderName,
        public readonly string $senderEmail,
        public readonly string $topic,
        public readonly string $messageBody,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->replyTo($this->senderEmail, $this->senderName)
            ->subject(__('Support Inquiry: :topic | DiasporaPlug EU', ['topic' => $this->topic]))
            ->greeting(__('New Support Inquiry Received'))
            ->line(__('**From:** :name (:email)', ['name' => $this->senderName, 'email' => $this->senderEmail]))
            ->line(__('**Topic:** :topic', ['topic' => $this->topic]))
            ->line($this->messageBody)
            ->salutation(__('DiasporaPlug EU Support Desk'));
    }
}
