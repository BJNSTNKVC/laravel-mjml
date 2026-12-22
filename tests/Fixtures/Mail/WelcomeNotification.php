<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Fixtures\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WelcomeNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     *
     * @param  string  $name  Name the email greets.
     */
    public function __construct(public string $name)
    {
        //
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return list<string>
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
        /** @var view-string $view */
        $view = 'mail.welcome';

        return (new MailMessage)->subject('Welcome')->view($view, ['name' => $this->name]);
    }
}
