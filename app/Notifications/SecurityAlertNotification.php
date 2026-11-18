<?php

namespace App\Notifications;

use App\Models\SecurityAlert;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SecurityAlertNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly SecurityAlert $alert) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Alerte de sécurité — SecureAccess')
            ->line('Une activité nécessitant votre attention a été détectée.')
            ->line($this->alert->description)
            ->line('Consultez les alertes dans SecureAccess. Aucun mot de passe ni secret ne figure dans ce message.');
    }
}
