<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Fixtures\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class WelcomeMail extends Mailable
{
    use Queueable;

    /**
     * Create a new message instance.
     *
     * @param  string  $name  Name the email greets.
     */
    public function __construct(public string $name)
    {
        //
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Welcome');
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        /** @var view-string $view */
        $view = 'mail.welcome';

        return new Content(view: $view);
    }
}
