# Converting MJML Files

Emails that already exist as `.mjml` files become Blade emails with one command. It needs no Node.js, and the emails
render as MJML renders the files:

```bash
php artisan mjml:convert emails/welcome.mjml
```

This writes `resources/views/mail/welcome.blade.php`, ready to edit and to [send](sending-emails.md) as `mail.welcome`.
The MJML file stays as it is.

## Several files

Pass a folder to convert every `.mjml` file in it. Those in folders below it keep their folder, so
`emails/orders/shipped.mjml` becomes `mail.orders.shipped`. A `node_modules` folder is skipped:

```bash
php artisan mjml:convert emails
```

Several files or folders at once work too:

```bash
php artisan mjml:convert emails/welcome.mjml emails/goodbye.mjml
```

## Options

| Option     | Description                                                       |
|------------|-------------------------------------------------------------------|
| `--output` | Folder to write the emails to, instead of `resources/views/mail`. |
| `--force`  | Overwrite emails that already exist.                              |

Without `--force`, an email that already exists is never touched, so one you edited is safe when the command runs again.
Two files that would become the same email are never both written, not even with `--force`.

An email is named after its file. Only dots become hyphens, as Laravel reads them as folders: `welcome.v2.mjml` becomes
`mail.welcome-v2`.

## What changes

The tags and attributes stay MJML's own, neatly indented. If they are [turned off](writing-emails.md#tags), the emails
use the ones with `x-`. A few things are written differently, so the email stays the same:

- HTML comments stay, except those with components in them. These become Blade comments, and readers no longer get them.
- Attributes without a value, such as `inline`, become `inline=""`.
- MJML tags in the text of a component get `@verbatim` around them, as MJML doesn't render those either.

## Mistakes

MJML says little about broken markup. The command shows what it found below the name of the file, with the line in it:

```
emails/welcome.mjml ................ resources/views/mail/welcome.blade.php
⇂ Line 12 (mj-text) — mj-text is never closed, so MJML leaves out its contents
```

The email is written all the same, contents included. A file is only left out, and marked as `FAILED`, when part of the
email would be lost: when a tag never ends, when the file isn't saved as UTF-8 or when it isn't a single `<mjml>` email.
The others are still converted, and the command ends with an error code.

## What to do by hand

- [`<mj-include>`](../src/Components/Include/docs/README.md) stays as it is, but its path now starts at the folder of the
  Blade email. Change the path or move the file, or put [`@include`](writing-emails.md#partials) in its place.
  Files without `<mjml>`, which others include, can't be converted.
- Placeholders of another template language stay as they are. Blade runs anything between `{{ }}` as PHP, so replace
  them before rendering the email, and only convert files you trust.
- Components that aren't MJML's own stay too, and need a Blade component with the same name.
