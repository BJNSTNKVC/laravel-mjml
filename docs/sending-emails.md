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

The subject only names the email in the inbox. To name the document as well, give the view a
[title](../src/Components/Title/docs/README.md). To choose the text inboxes show next to the subject, give it a
[preview](../src/Components/Preview/docs/README.md).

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

Embed images with `$message->embed()`, as in any Laravel email. Its result goes in the `src` of an
[Image](../src/Components/Image/docs/README.md) component:

```blade
<x-mj-image alt="Logo" src="{{ $message->embed(public_path('images/logo.png')) }}" width="120px" />
```

The image is sent along with the email, and previews show it in place.

## Size

Gmail cuts off emails over 102 KB and hides the rest behind a link, often along with the unsubscribe link. Images don't
count, as only the HTML does.

Every email is made smaller while it renders, with nothing to turn on. Runs of spaces and line breaks become one, as
browsers show them anyway, and inline styles lose the spaces between their declarations. These keep every space:

- `<pre>`, `<textarea>` and `<script>`.
- Tags with a `white-space` of `pre`, `pre-wrap`, `pre-line` or `break-spaces` in their `style`.
- HTML comments, non-breaking spaces and the values of attributes other than `style`.

To show the line breaks of a text someone typed, set `white-space` on the tag itself, or through a
[Style](../src/Components/Style/docs/README.md) component with `inline`. Set in any other stylesheet, it isn't noticed,
and blank lines are lost:

```blade
<x-mj-text>
    <div style="white-space: pre-line">{{ $comment }}</div>
</x-mj-text>
```

Long emails can still reach the limit. Check the size of one with a lot of content in a test:

```php
$this->assertLessThan(102 * 1024, strlen((new OrderMail($order))->render()));
```

If it is too large, show fewer items and link to the rest. Use Blade comments for notes to yourself, as HTML comments
are sent along.

## Tests

Laravel's assertions for mailables work as usual:

```php
(new WelcomeMail($user))
    ->assertSeeInHtml('Hello John Doe,')
    ->assertSeeInOrderInHtml(['Hello John Doe,', 'Lorem ipsum dolor sit amet.']);
```

Let them fail on misspelled attributes and misplaced components too, by making the package
[strict](finding-mistakes.md#strictness) in tests.
