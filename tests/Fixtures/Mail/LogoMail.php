<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Fixtures\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class LogoMail extends Mailable
{
    /**
     * Create a new message instance.
     *
     * @param  string  $logo  Image the email embeds, as PNG data.
     */
    public function __construct(public string $logo)
    {
        //
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Logo');
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        /** @var view-string $view */
        $view = 'mail.logo';

        return new Content(view: $view);
    }
}
