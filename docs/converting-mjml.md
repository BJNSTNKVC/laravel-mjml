# Converting MJML Files

Emails that already exist as `.mjml` files become Blade emails with one command. It needs no Node.js, and the emails
render as MJML renders the files:

```bash
php artisan mjml:convert emails/welcome.mjml
```

This writes `resources/views/mail/welcome.blade.php`, ready to edit and to [send](sending-emails.md) as `mail.welcome`.
The MJML file stays as it is. What works differently from then on is in [Moving from MJML](moving-from-mjml.md).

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

The command reads them to find mistakes, and lists them as `INCLUDED`. So are files without `<mjml>`, which are no
emails, and those with `<mjml>` that another email includes. Convert one of the latter alone to get an email of its own.

When a file has [placeholders](#placeholders), every email that includes it passes their values in
[`:data`](../src/Components/Include/docs/README.md#data), also for the files inside that one:

```html
<!-- emails/partials/footer.mjml -->
<mj-text>Sent to {{ email }}</mj-text>
```

```blade
{{-- resources/views/mail/welcome.blade.php --}}
<mj-include path="../../../emails/partials/footer.mjml" :data="['email' => $email]" />
```

After adding a placeholder to a file, add it to `:data` by hand, or convert the emails again with `--force`. When the
service that sends the emails fills one in, take it out of `:data` and the file keeps it as it is.

Blade doesn't run in these files, so loops, conditions and anything in CSS files reach readers as they are. The command
warns about those:

```
emails/partials/footer.mjml .................................................. INCLUDED
⇂ Needs $email
⇂ Line 3 has {{#if vip}}, which emails show as it is. Turn this file into a Blade partial to fill it in
```

To do so, copy the contents of the file to a view, such as `mail/partials/footer.blade.php`, and put
[`@include`](writing-emails.md#partials) in place of the `<mj-include>`. Leave the warning be when another service, such
as the one that sends the emails, takes care of it.

## Placeholders

Files written for another template language have placeholders such as `{{ first_name }}`. Those become Blade variables,
in text and in attributes alike:

| In the MJML file                    | In the Blade email                                               |
|-------------------------------------|------------------------------------------------------------------|
| `{{ first_name }}`                  | `{{ $first_name }}`                                              |
| `{{ order.number }}`                | `{{ data_get($order, 'number') }}`, for arrays and objects alike |
| `{{{ intro }}}` or `{!! $intro !!}` | `{!! $intro !!}`, which prints HTML without escaping it          |

The command tells which variables an email needs, those of the files it includes among them:

```
emails/welcome.mjml ................ resources/views/mail/welcome.blade.php
⇂ Needs $first_name and $order
```

[Pass them to the view](sending-emails.md) when you send it. Laravel throws an error when one is missing, while a value
that isn't in `$order` prints nothing:

```php
return new Content(
    view: 'mail.welcome',
    with: ['first_name' => $this->user->first_name, 'order' => $this->order],
);
```

Without [`--syntax`](#handlebars), only variables are converted. Loops, conditions, filters and the like stay as text,
which readers would see, so the command lists them:

```
⇂ Line 7 has {{#if vip}}, which is not supported
```

They have an `@` in front in the email, or `&#123;` for their first brace in the attributes of a component. Replace them
with [Blade](writing-emails.md), such as `@if($vip)`. Inside a loop, the names of its items need changing as well, as
the command can't tell them from other variables. The names `app`, `component`, `message` and `this`, and those that
start with `_`, are taken by PHP or Laravel, so rename these to something else.

When the service that sends the emails fills in a placeholder itself, write it as `@{{ first_name }}` in the email.

Nothing else in the file runs, with or without `--syntax`. PHP tags, and words that Blade knows as a directive, such as `@if`, reach readers
as text. Their first character is written as an echo, such as `{!! '@' !!}if`.

An MJML file that already has more Blade in it than variables needs no converting. Rename it to `.blade.php` and put it
with your views.

## Handlebars

Tell the command when files are written with [Handlebars](https://handlebarsjs.com), and it converts their loops,
conditions and comments too:

```bash
php artisan mjml:convert emails --syntax=handlebars
```

```html
{{!-- Sent after an order --}}
<mj-raw>{{#each order.products}}</mj-raw>
<mj-section css-class="{{#if @last}}last{{/if}}">
  <mj-column>
    <mj-text>{{name}}, ordered by {{../customer}}</mj-text>
  </mj-column>
</mj-section>
<mj-raw>{{/each}}</mj-raw>
```

```blade
{{-- Sent after an order --}}
@foreach(data_get($order ?? null, 'products') ?? [] as $product)
    <mj-section css-class="{{ $loop->last ? 'last' : '' }}">
        <mj-column>
            <mj-text>{{ data_get($product, 'name') }}, ordered by {{ $customer }}</mj-text>
        </mj-column>
    </mj-section>
@endforeach
```

An `<mj-raw>` with nothing but the start or end of a block isn't needed in Blade, so it is left out. Names inside a
loop belong to its items, so `Needs` only lists what you have to pass to the view: here `$order` and `$customer`.

| Handlebars                                               | Blade                                                  |
|----------------------------------------------------------|--------------------------------------------------------|
| `{{name}}`, `{{order.number}}`, `{{order.[line items]}}` | `{{ $name }}`, `{{ data_get($order, 'number') }}`      |
| `{{{note}}}`, `{{&note}}`                                | `{!! $note !!}`                                        |
| `{{#if}}`, `{{#unless}}`, `{{else}}`, `{{else if}}`      | `@if`, `@else`, `@elseif`                              |
| `{{#each products}}`, with or without `{{else}}`         | `@forelse` with `@empty`, or `@foreach`                |
| `{{#each products as \|product id\|}}`                   | `@foreach($products ?? [] as $id => $product)`         |
| `{{#with address}}`                                      | `@if`, with the names in it read from `$address`       |
| `this`, `../name`, `@root.name`                          | The variable or item they refer to                     |
| `@index`, `@first`, `@last`, `@key`, `@../index`         | `$loop->index`, `$loop->first` and so on, or `$key`    |
| `{{lookup names id}}`, `products.length`                 | `data_get()`, `Value::length()`                        |
| `{{! note }}`, `{{log name}}`                            | `{{-- note --}}`                                       |
| `\{{name}}`                                              | `@{{name}}`, which prints `{{name}}`                   |
| `{{~name~}}`                                             | `{{ $name }}`, without the spaces next to it           |

Conditions use `Value` from the package, as Handlebars and PHP don't agree on what is false: the text `"0"` is true in
Handlebars, and an empty collection is false. A variable that is missing makes a condition false and a list empty, as it
does in Handlebars. One that is printed still has to be passed. Replace the checks with your own, such as `@if($vip)`,
where the difference doesn't matter.

Everything else stays as text and is listed, along with what is inside it when it is a block:

- Helpers, such as `{{upper name}}` and `{{#if (eq a b)}}`, those of your own included. Work these values out in the
  [Mailable](sending-emails.md), or write them in Blade.
- Partials, such as `{{> footer}}`. Use [`@include`](writing-emails.md#partials) instead.
- Sections, such as `{{#user}}` and `{{^user}}`. Write `{{#if}}`, `{{#with}}` or `{{#each}}` in the file to tell which
  of these it is.
- `{{else each}}` and `{{else with}}`, and blocks that don't end in the same tag, attribute or component they start in.
- Loops in the attributes of a component, as Blade runs no `@foreach` there.
- `{{this}}` outside of a loop, and names a variable in PHP can't have.

[Shared files](#shared-files) get the variables they need, also from the item of a loop around the `<mj-include>`. Blocks
inside these files are only listed, with or without `--syntax`, as Blade doesn't run in there.

Handlebars also leaves out the rest of a line that has only the start or end of a block on it. Blade keeps it, which can
leave a space between two texts. Browsers and email clients show no more than one.

## Options

| Option     | Description                                                       |
|------------|-------------------------------------------------------------------|
| `--output` | Folder to write the emails to, instead of `resources/views/mail`. |
| `--force`  | Overwrite emails that already exist.                              |
| `--syntax` | Template language of the files: `handlebars`.                     |

Without `--force`, an email that already exists is never touched, so one you edited is safe when the command runs again.
Two files that would become the same email are never both written, not even with `--force`.

An email is named after its file. Only dots become hyphens, as Laravel reads them as folders: `welcome.v2.mjml` becomes
`mail.welcome-v2`.

## What changes

The tags and attributes stay MJML's own, neatly indented. If they are [turned off](writing-emails.md#tags), the emails
use the ones with `x-`. A few things are written differently, so the email stays the same:

- HTML comments stay, except those with components in them. These become Blade comments, and readers no longer get them.
- Attributes without a value, such as `inline`, become `inline=""`.
- A `data` attribute on an `<mj-include>` is left out, as it does nothing in MJML.
- MJML tags in the text of a component get `@verbatim` around them, as MJML doesn't render those either. With variables
  in the same text, their first character is written as an echo instead.

## Mistakes

The command shows what needs a look below the name of each file, with the line in it. It ends with the number of files
to check, or tells you that there is nothing to fix:

```
emails/welcome.mjml ................ resources/views/mail/welcome.blade.php
⇂ Line 9 (mj-section) — Attribute pading is illegal
⇂ Line 12 (mj-text) — mj-text is never closed, so MJML leaves out its contents
⇂ Line 20 (mj-chart) — mj-chart is not part of MJML, and the app has no Blade component with that name

 WARN  The app has no Blade component yet for mj-chart. Emails with such a tag can't render until you add one or remove the tag.

 WARN  Converted 1 email. Check what is listed below 1 file.
```

| Found in the file              | In the email                                                             |
|--------------------------------|--------------------------------------------------------------------------|
| Attribute MJML doesn't know    | Stays, and does nothing. One with a name Blade can't read is left out.   |
| Component MJML doesn't know    | Stays, and [needs a component](#components-mjml-doesnt-have) in the app. |
| Component in the wrong place   | Stays, and may look different than you expect.                           |
| HTML tag between components    | Stays, but readers never get it. Any components inside it still show.    |
| Tag that isn't closed          | Is closed, and keeps its contents.                                       |

The email is written all the same. A file is only left out, and marked as `FAILED`, when part of the email would be lost:
when a tag never ends, when the file isn't saved as UTF-8, when there is more next to its `<mjml>`, or when a file it
includes is missing or can't be read. The others are still converted, and the command ends with an error code.

Unknown attributes, misplaced components and HTML tags are also [reported](finding-mistakes.md) whenever the email
renders, so those still there turn up in the log or in tests.

## Components MJML doesn't have

MJML can be extended with components from others, such as `<mj-chart>`. The package doesn't have those, so an email with
one throws an error until you do one of these:

- Remove the tag from the email, also from its `<mj-attributes>`.
- Add a [component of your own](writing-emails.md#components-of-your-own) with the same name, such as
  `resources/views/components/mj-chart.blade.php`. Put any HTML in it in
  [`<mj-raw>`](../src/Components/Raw/docs/README.md), as columns only take components:

```blade
@props(['type'])

<mj-raw>
    <tr>
        <td><img src="https://example.com/{{ $type }}.png" alt="" /></td>
    </tr>
</mj-raw>
```

The command doesn't report a component the app already has. Files loaded with `<mj-include>` only find class components
that are registered with `Blade::component()`, and leave out all others.
