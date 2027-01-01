# Style

The Style component adds CSS of your own to an email, for designs the attributes of the components don't cover. The CSS
goes in the head of the email, or on the elements it is for.

## Usage

Put it in the [Head](../../Head/docs/README.md), and give the elements to style a class:

```blade
<mjml lang="en">
    <mj-head>
        <mj-style inline="inline">
            .price { color: #e63946; font-weight: bold; }
        </mj-style>
        <mj-style>
            a:hover { text-decoration: none; }
        </mj-style>
    </mj-head>
    <mj-body>
        <mj-section>
            <mj-column>
                <mj-text>Total: <span class="price">$20</span></mj-text>
            </mj-column>
        </mj-section>
    </mj-body>
</mjml>
```

The first one ends up on the element itself:

```html
<span class="price" style="color:#e63946;font-weight:bold;">$20</span>
```

The second one renders in the `<head>` of the email, after the styles of the components:

```html
<style type="text/css">
    a:hover { text-decoration: none; }
</style>
```

## Attributes

| Attribute | Default | Description                                                            |
|-----------|---------|------------------------------------------------------------------------|
| `inline`  | None    | Set it to `inline` to put the CSS on the elements instead of the head. |

`inline` without a value works too. With any other value, the CSS goes in the head. As in MJML, every other attribute is
left out of the email.

## In the head or on elements

Not every email client reads the styles in the head, but all of them read those on elements. Use both for what each is
good at:

| CSS                                                                 | Where it goes |
|---------------------------------------------------------------------|---------------|
| Colors, fonts, spacing and anything else the email can't do without | On elements   |
| Media queries, such as styles for phones                            | In the head   |
| `:hover` and other states of links                                  | In the head   |
| `@font-face`, `@import` and pseudo-elements, such as `::before`     | In the head   |

Whatever is in the lower three rows can't be written on an element. With `inline`, it is left out of the email without
a warning, as in MJML.

## Phones

The mobile sites of Gmail and Outlook, which open in the browser of a phone, ignore all styles in the head, media
queries included. CSS without `inline` does nothing there, and neither do the styles that components put in the head, as
in MJML:

- [Columns](../../Column/docs/README.md#phones) still stack, as the styles on their elements are the ones for phones.
- An [Image](../../Image/docs/README.md#phones) with `fluid-on-mobile` keeps its width.
- A [Carousel](../../Carousel/docs/README.md#phones) shows its first image without arrows, and too wide in Gmail.
- A [Table](../../Table/docs/README.md#borders) leaves out the border of a `<tr>`.
- A [Navbar](../../Navbar/docs/README.md#phones) shows its links instead of an icon.
- An [Accordion](../../Accordion/docs/README.md#opening-and-closing) shows all of its texts.

Gmail also leaves out the underline that browsers give links. Set it on the links themselves, along with their color:

```blade
<mj-style inline="inline">
    a { color: #1d3557; text-decoration: underline; }
</mj-style>
```

Buttons, menus and social links have a color and decoration of their own, so they stay as they are.

## Styling components

Components put their `css-class` on their outermost tag, or on the cell around them. The text of a
[Text](../../Text/docs/README.md) component is in a `<div>` in that cell:

```blade
<mj-style inline="inline">
    .quiet div { color: #999999 !important; }
</mj-style>
```

```blade
<mj-text css-class="quiet">Lorem ipsum</mj-text>
```

Components write their attributes and the defaults of those on the elements too, and these count more than CSS. That is
what the `!important` is for. With `inline`, it only decides which value is kept and doesn't end up in the email.

An attribute is simpler where there is one. To set it for many components at once, use the
[Attributes](../../Attributes/docs/README.md) component.

## Selectors

In the head, any selector works that the email client knows. With `inline`, nearly every CSS selector does, `:has()`
included. These don't match anything:

- States, such as `:hover`, `:link` and `:required`. `:checked`, `:disabled` and `:enabled` work.
- Pseudo-elements, such as `::before`.
- `:dir()` for text whose direction depends on its contents, as with `dir="auto"`.
- Selectors with a mistake in them, such as an unknown namespace.

In a list with commas, the others still match. Nothing warns about a selector that matches no element.

## Which one counts

With `inline`, an element gets each property from the last of these that sets it:

1. The CSS, where a more specific selector counts more, and the later one of two that are equally specific.
2. The `style` of the element, which is also where components write their attributes.
3. The CSS marked as `!important`.

CSS in the head comes after all of these, so it needs `!important` to change a property the element already has. That
is how styles for phones replace the ones for wider screens:

```blade
<mj-style inline="inline">
    .button { width: 200px; }
</mj-style>
<mj-style>
    @media only screen and (max-width: 480px) {
        .button { width: 100% !important; }
    }
</mj-style>
```

## Tables and images

Classic Outlook reads some styles better from an attribute. With `inline`, an element that the CSS matches also gets the
attributes for the styles it has:

| Style                                                                  | Attribute                                  | Elements                               |
|------------------------------------------------------------------------|--------------------------------------------|----------------------------------------|
| `width` and `height`, in pixels or `auto`                              | `width` and `height`                       | `<table>`, `<td>`, `<th>` and `<img>`  |
| `width` and `height`, in percent                                       | `width` and `height`                       | `<table>`, `<td>` and `<th>`           |
| `background-color`, `background-image`, `text-align`, `vertical-align` | `bgcolor`, `background`, `align`, `valign` | `<table>` and everything it is made of |

## Variables

Few email clients know CSS variables. With `inline`, they are replaced by their values:

```blade
<mj-style inline="inline">
    :root { --brand: #e63946; }
    .price { color: var(--brand); }
</mj-style>
```

```html
<span class="price" style="color:#e63946;">$20</span>
```

This only works for elements the CSS matches. A variable in the attribute of a component stays as it is, and so does one
in the head.

## Values from Blade

CSS can use Blade like any other part of the email:

```blade
<mj-style inline="inline">
    .price { color: {{ config('mail.colors.brand') }}; }
</mj-style>
```

`{{ }}` turns quotes into entities, which CSS doesn't read. Print a value with quotes, such as a font name, with
`{!! !!}`, and only do so with values that don't come from users.

## Classic Outlook

Classic Outlook gets tables of its own in conditional comments, which CSS on elements doesn't reach. Style those from
the head, through the classes with `-outlook` at the end that [Section](../../Section/docs/README.md) and
[Column](../../Column/docs/README.md) give them.

## More than one

An email can have any number of styles, so one can add to those of its layout. They are read in the order they were
written, as if they were a single one.

## Differences from MJML

The CSS is applied as by MJML 5.4, with these exceptions:

- MJML ignores `inline` without a value, or set to `true`, and puts the CSS in the head.
- MJML adds an empty `<style>` tag for a component without contents. Here nothing is added.
- MJML drops a selector with a comma in an attribute or in brackets, such as `:not(.one, .two)`. Here it works.
- MJML counts a class repeated in a selector, such as `.one.one`, only once. Here each of them counts, as in browsers.
- MJML also knows `:required` and a few selectors of jQuery, such as `:first` and `:eq()`. Here they match nothing.
- Comments that tell MJML to skip CSS, such as `/* juice ignore next */`, do nothing here.
