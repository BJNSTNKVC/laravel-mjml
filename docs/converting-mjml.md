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

## Shared files

Files an email loads with [`<mj-include>`](../src/Components/Include/docs/README.md) stay as they are, so emails that
shared a footer still do, and so do other tools that use it. Only the path changes, as it now starts at the folder of
the Blade email:

```html
<!-- emails/welcome.mjml -->
<mj-include path="./partials/footer.mjml" />
```

```blade
{{-- resources/views/mail/welcome.blade.php --}}
<mj-include path="../../../emails/partials/footer.mjml" />
```

Keep these files in the app, in the same place, on every server that renders the emails. Convert again with `--force`
after moving them, or change the paths by hand.

The command reads them to find mistakes, and lists them as `LOADED BY EMAILS`. So are files without `<mjml>`, which are
no emails, and those with `<mjml>` that another email includes. Convert one of the latter alone to get an email of its
own.

Blade doesn't run in these files, so `{{ email }}` would reach readers like that. The command warns about it:

```
emails/partials/footer.mjml .......................................... LOADED BY EMAILS
⇂ Line 3 has {{ email }}, which emails show as it is. Turn this file into a Blade partial to fill it in
```

To do so, copy its contents to a view, such as `mail/partials/footer.blade.php`, and put
[`@include`](writing-emails.md#partials) in place of the `<mj-include>`. Leave the warning be when another service, such
as the one that sends the emails, fills it in.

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
email would be lost: when a tag never ends, when the file isn't saved as UTF-8, when there is more next to its `<mjml>`,
or when a file it includes is missing or can't be read. The others are still converted, and the command ends with an
error code.

## What to do by hand

- Placeholders of another template language stay as they are. Blade runs anything between `{{ }}` as PHP, so replace
  them before rendering the email, and only convert files you trust.
- Components that aren't MJML's own stay too, and need a Blade component with the same name.
