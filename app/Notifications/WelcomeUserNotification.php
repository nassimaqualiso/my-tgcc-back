<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WelcomeUserNotification extends Notification
{
    use Queueable;

    public string $password;

    /**
     * Create a new notification instance.
     */
    public function __construct(string $password)
    {
        $this->password = $password;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Votre compte a été créé avec succès !')
            ->view('emails.welcome-user', [
                'user' => $notifiable,
                'password' => $this->password,
                'url' => env('APP_FRONT_URL') . '/login',
            ]);
        // ->line('Bienvenue à notre application ' . $notifiable->name)
        // ->line('Votre mot de passe est: ' . $this->password)
        // ->action('Se connecter', env('APP_FRONT_URL') . '/login')
        // ->line('Merci d\'avoir utilisé notre application!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
