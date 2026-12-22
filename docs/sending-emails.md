# Sending Emails

An email built from the components is an ordinary Blade view, so any Mailable or notification can send it. It renders
in PHP alone, with no Node, binary or outside service, and there is nothing to install or configure.

## Mailables

Write the email in a view that starts with `<x-mjml>`:

```blade
{{-- resources/views/mail/welcome.blade.php --}}
<x-mjml lang="en">
    <x-mj-body>
        <x-mj-section>
            <x-mj-column>
                <x-mj-text font-size="20px">Hello {{ $name }},</x-mj-text>
                <x-mj-text>Lorem ipsum dolor sit amet.</x-mj-text>
            </x-mj-column>
        </x-mj-section>
    </x-mj-body>
</x-mjml>
```

Then name it as the view of the mailable:

```php
public function content(): Content
{
    return new Content(
        view: 'mail.welcome',
        with: ['name' => $this->user->name],
    );
}
```

The view gives a complete document, with its styles in the head, so Laravel sends it as it is. Use `view` rather than
`markdown`, as Laravel adds the styles of its own mail theme to every tag of a Markdown email.

The components only make the HTML version. Pass a plain text view as `text` to send one along with it.

## Notifications

Give the view to the mail message:

```php
public function toMail(object $notifiable): MailMessage
{
    return (new MailMessage)
        ->subject('Welcome')
        ->view('mail.welcome', ['name' => $notifiable->name]);
}
```

`toMail` can also return a mailable.

## Queues

Queued mailables and notifications render the email when the worker sends it, the same as when it is sent right away.

## Previews

Return a mailable, or the mail message of a notification, from a route to see the email in a browser:

```php
Route::get('/mail/welcome', fn () => new WelcomeMail(User::first()));
```

## Images

Embed images with `$message->embed()`, as in any Laravel email:

```blade
<x-mj-text>
    <img src="{{ $message->embed(public_path('images/logo.png')) }}" alt="Logo">
</x-mj-text>
```

The image is sent along with the email, and previews show it in place.

## Tests

Laravel's assertions for mailables work as usual:

```php
(new WelcomeMail($user))
    ->assertSeeInHtml('Hello John Doe,')
    ->assertSeeInOrderInHtml(['Hello John Doe,', 'Lorem ipsum dolor sit amet.']);
```

Let them fail on misspelled attributes and misplaced components too, by making the package
[strict](finding-mistakes.md#strictness) in tests.
