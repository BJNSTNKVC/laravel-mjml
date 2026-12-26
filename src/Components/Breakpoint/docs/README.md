# Breakpoint

The Breakpoint component sets the screen width at which an email changes from its phone layout to its desktop one.
Columns stack below that width, and sit side by side from it up.

## Usage

Put it in the [Head](../../Head/docs/README.md):

```blade
<x-mjml lang="en">
    <x-mj-head>
        <x-mj-breakpoint width="320px" />
    </x-mj-head>
    <x-mj-body>
        <x-mj-section>
            <x-mj-column>
                <x-mj-text>Hello John Doe!</x-mj-text>
            </x-mj-column>
            <x-mj-column>
                <x-mj-text>Lorem ipsum</x-mj-text>
            </x-mj-column>
        </x-mj-section>
    </x-mj-body>
</x-mjml>
```

This renders, in the `<head>` of the email:

```html
<style type="text/css">
    @media only screen and (min-width:320px) {
        .mj-column-per-50 { width:50% !important; max-width: 50%; }
    }
</style>
<style media="screen and (min-width:320px)">
    .moz-text-html .mj-column-per-50 { width:50% !important; max-width: 50%; }
</style>
```

The second one is for Thunderbird. An email without columns has neither.

## Attributes

| Attribute | Default | Description                                                   |
|-----------|---------|---------------------------------------------------------------|
| `width`   | `480px` | Screen width, in pixels, from which columns sit side by side. |

The default is the one of the [whole app](#for-every-email), which is `480px` unless it sets another. A number without a
unit is read as pixels. An empty width counts as a missing one, and so does one in another unit, such as `30em` or
`50%`. As in MJML, every other attribute is left out of the email.

## For every email

To set the breakpoint of all emails at once, publish the configuration file:

```bash
php artisan vendor:publish --tag=mjml-config
```

Then change `breakpoint` in `config/mjml.php`:

```php
'breakpoint' => '600px',
```

It takes the same widths as the component, and goes back to `480px` with any other. An email that has the component with
a width uses that one instead.

## Choosing a width

The width is compared with the space the email client gives the email, not with the width of the email itself. That is
the screen on a phone, but only the window or the reading pane on a computer.

- A lower width keeps columns side by side on more phones. It suits narrow columns, such as a row of icons.
- A higher width stacks columns sooner, on small tablets and in narrow windows too. It suits columns with a lot of text.

Above the width of the [Body](../../Body/docs/README.md), which is 600 pixels unless it sets another, columns also stack
where the whole email would fit.

## What it changes

Everything that differs between phones and wider screens follows it: the width of columns, the
[gutters](../../Section/docs/README.md) between them, and the styles other components have for phones, which apply up to
one pixel below it.

Email clients that ignore media queries show the stacked version on every screen. Classic Outlook ignores them too, but
always shows columns side by side.

## More than one

The last one in the head counts, so an email can replace the breakpoint of its layout. When the last one has no width,
the email goes back to the default.

## Differences from MJML

The media queries are the ones MJML 5.4 writes, apart from whitespace. MJML also prints a width it doesn't accept, and
one that is empty or has no unit then leaves columns stacked on every screen. Here a number without a unit is read as
pixels, and any other width MJML doesn't accept leaves the breakpoint at the default.

MJML has no option for the breakpoint of every email.
