# Font

The Font component loads a web font, such as the one of a brand. An email only loads it when something in its body uses
it.

## Usage

Put it in the [Head](../../Head/docs/README.md), and use its name in a `font-family`:

```blade
<x-mjml lang="en">
    <x-mj-head>
        <x-mj-font name="Raleway" href="https://fonts.googleapis.com/css2?family=Raleway:wght@400;700&display=swap" />
    </x-mj-head>
    <x-mj-body>
        <x-mj-section>
            <x-mj-column>
                <x-mj-text font-family="Raleway, Arial, sans-serif">Hello John Doe!</x-mj-text>
            </x-mj-column>
        </x-mj-section>
    </x-mj-body>
</x-mjml>
```

This renders, in the `<head>` of the email:

```html
<!--[if !mso]><!-->
<link href="https://fonts.googleapis.com/css2?family=Raleway:wght@400;700&amp;display=swap" rel="stylesheet" type="text/css">
<style type="text/css">
    @import url(https://fonts.googleapis.com/css2?family=Raleway:wght@400;700&display=swap);
</style>
<!--<![endif]-->
```

Some email clients only follow the `<link>` and others only the `@import`, so the font is loaded with both.

## Attributes

| Attribute | Default | Description                                                               |
|-----------|---------|---------------------------------------------------------------------------|
| `name`    | None    | Name of the font, as written in a `font-family`.                          |
| `href`    | None    | Address of the stylesheet that has the font, not of the font file itself. |

A font needs both, and isn't loaded without them. As in MJML, every other attribute is left out of the email.

## Clients without web fonts

Many email clients, Gmail among them, don't load web fonts. They show the next font in the `font-family` that the
device has, so always end it with common ones:

```blade
<x-mj-text font-family="Raleway, Arial, sans-serif">Hello John Doe!</x-mj-text>
```

Classic Outlook can show Times New Roman in place of a web font it tries to load. The font is therefore loaded in a
conditional comment that it skips, which leaves it with the common ones.

## When a font is loaded

A font is loaded when its name is in a `font-family` of the body, in the attribute of a component or in the `style` of a
tag. A [Style](../../Style/docs/README.md) component with `inline` counts as well. Upper and lower case don't matter. A
font that is only used in CSS in the head isn't loaded, so name it in the body as well.

As in MJML, the name can also be part of a longer one. An email that uses Roboto Condensed therefore loads Roboto too.

## Fonts for every email

Open Sans, Droid Sans, Lato, Roboto and Ubuntu are loaded from Google Fonts without this component. To change that list
for the whole app, publish the configuration file:

```bash
php artisan vendor:publish --tag=mjml-config
```

Then add, change or remove fonts under `fonts` in `config/mjml.php`, each with its name and the address of its
stylesheet:

```php
'fonts' => [
    'Raleway' => 'https://fonts.googleapis.com/css2?family=Raleway:wght@400;700&display=swap',
],
```

Only the fonts listed there are left, so this app no longer loads any of the five above. With an empty list, emails load
nothing but the fonts in their own head. As with this component, an email only loads the ones it uses.

The list doesn't change which font components ask for. [Text](../../Text/docs/README.md), for example, still names
Ubuntu first, which only shows on devices that have it once it is off the list. Set a `font-family` for all of them with
the [Attributes](../../Attributes/docs/README.md) component.

## Replacing a font

To load a font of that list from somewhere else in one email, use its name with another address:

```blade
<x-mj-font name="Ubuntu" href="https://example.com/fonts/ubuntu.css" />
```

With an empty `href`, it isn't loaded at all:

```blade
<x-mj-font name="Ubuntu" href="" />
```

## More than one

An email can have any number of fonts. When two have the same name, the last one in the head counts, so an email can
replace the font of its layout.

## Differences from MJML

The list in `config/mjml.php` does what the `fonts` option does in MJML, and has the same fonts in it at first.

The fonts are loaded as by MJML 5.4, apart from whitespace, with two exceptions:

- MJML loads a font without an `href` from a broken address. Here it isn't loaded.
- MJML prints the address as it is. Here special characters in it are escaped or encoded, so spaces, quotes and brackets
  don't break the email.
