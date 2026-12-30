# Theming

A theme holds the look of a brand: its colors, its font and the default attributes of components. Set it once in the
configuration, and every email follows it. An app can have several themes, and each email can pick its own.

## Setting your brand

Publish the configuration file:

```bash
php artisan vendor:publish --tag=mjml-config
```

Then change the `default` theme in `config/mjml.php`:

```php
'themes' => [
    'default' => [
        'primary' => '#14532d',
        'accent' => '#b45309',
        'text' => '#3f3f46',
        'font' => 'Verdana, sans-serif',

        'attributes' => [
            'mj-all' => ['font-family' => 'var(--theme-font)'],
            'mj-text' => ['color' => 'var(--theme-text)', 'font-size' => '16px', 'line-height' => '1.5'],
            'mj-button' => ['background-color' => 'var(--theme-accent)'],
        ],
    ],
],
```

These are the values the [ready-made templates](templates.md) use:

| Value     | Styles                                                    | Default                        |
|-----------|-----------------------------------------------------------|--------------------------------|
| `primary` | Titles, and the background of headers and other sections. | `#1e3a5f`                      |
| `accent`  | Buttons, and links and lines that stand out.              | `#c2410c`                      |
| `text`    | Longer texts.                                             | `#525252`                      |
| `font`    | Font of all components.                                   | `Helvetica, Arial, sans-serif` |

Those you leave out keep their default. The templates put white text on `primary` and `accent`, so pick colors that
are dark enough for it.

On their own, the values change nothing in the emails you write. Those only follow the theme through its
[default attributes](#default-attributes), or where they [use a value](#using-values).

## Using values

Write `var(--theme-<name>)` wherever an email needs a value of its theme. It works in attributes, in `<mj-style>` and in
the `style` of your own HTML:

```blade
<mj-section background-color="var(--theme-primary)">
    <mj-column>
        <mj-text>
            Hello John Doe, <a href="https://example.com" style="color: var(--theme-accent);">read more</a>.
        </mj-text>
    </mj-column>
</mj-section>
```

It looks like a CSS variable, which many email clients don't support, so the package writes the value itself into the
email:

```html
<a href="https://example.com" style="color:#c2410c;">read more</a>
```

Add as many values as you like, under names with letters, numbers, hyphens and underscores. They can be anything an
attribute takes:

```php
'default' => [
    'muted' => '#a1a1aa',
    'logo' => 'https://example.com/images/logo.png',
],
```

```blade
<mj-image alt="Acme" src="var(--theme-logo)" width="120px" />
```

As in CSS, a second value counts when the theme doesn't have the first one, such as `var(--theme-muted, #a1a1aa)`.
Without one, a name the theme doesn't have is [reported](finding-mistakes.md). Variables that don't start with
`--theme-` are left alone.

## Default attributes

The `attributes` of a theme set defaults for every email, as
[`<mj-attributes>`](../src/Components/Attributes/docs/README.md) does for one. Each tag has its own, `mj-all` is for
every component, and `mj-class` has classes by name:

```php
'attributes' => [
    'mj-all' => ['font-family' => 'var(--theme-font)'],
    'mj-divider' => ['border-color' => '#e4e4e7', 'border-width' => '1px'],

    'mj-class' => [
        'heading' => ['color' => 'var(--theme-primary)', 'font-size' => '24px'],

        'dark' => [
            'background-color' => 'var(--theme-primary)',
            'mj-text' => ['color' => '#ffffff'],
        ],
    ],
],
```

```blade
<mj-text mj-class="heading">Lorem ipsum</mj-text>
```

A tag inside a class, like `mj-text` in `dark`, is for the components inside the one with that class.

What an email sets itself wins:

- An attribute written on a component always counts.
- For the same tag or class, `<mj-attributes>` in the email wins over the theme, one attribute at a time.
- An `<mj-all>` in the email also wins over what the theme sets for a tag.

Classes win over tags, wherever the two are set. With `mj-class="heading"`, a text has the color of that class in the
theme, even in an email with a color for `<mj-text>`.

## Several themes

Add a theme for each brand, season or kind of email:

```php
'themes' => [
    'default' => [
        'primary' => '#14532d',
        'accent' => '#b45309',
    ],

    'winter' => [
        'primary' => '#0c4a6e',
    ],
],
```

A theme only needs what is different. The rest comes from `default`, values and attributes alike, so `winter` has the
same `accent`.

### For the whole app

Emails have the theme named in `theme`, which you can set in `.env`:

```
MJML_THEME=winter
```

### For one email

Name another in the `theme` attribute of the email:

```blade
<mjml lang="en" theme="winter">
    ...
</mjml>
```

It can also come from the data of the email, for an app that sends in the name of several brands:

```blade
<mjml lang="en" :theme="$order->brand">
    ...
</mjml>
```

Without a value, the email has the theme of the app. A theme that doesn't exist is [reported](finding-mistakes.md), and
the email has the `default` one.

A [layout](writing-emails.md#layouts) that passes its attributes on to `<mjml>` takes a theme like any other attribute:

```blade
<x-mail.layout theme="winter">
    ...
</x-mail.layout>
```

## Templates

The [ready-made templates](templates.md) use the four values above, so one you copy has your colors and font from the
start. Their placeholder pictures don't change, and neither do a few colors that go with those. Replace both in the
copy.

These have colors of their own and only take the font: Article Digest, Black Friday, Loyalty Reward, Online Store and
Travel Deals. Christmas is the other way around, with your colors and a font of its own. The titles of Art
Exhibition, Product Carousel and Real Estate keep their font too.

## Fonts

An email loads a web font when its theme names one from
[the list of the app](../src/Components/Font/docs/README.md#fonts-for-every-email). Many clients, such as Gmail, don't
load web fonts and show the next one in the `font`, so follow it with one most devices have.

Double quotes around the name of a font become single ones, as it also ends up inside the `style` of a tag.

## Differences from MJML

MJML has no themes. It reports the `theme` attribute, and leaves `var(--theme-primary)` in the email as it is.
