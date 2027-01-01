# Accordion

The Accordion component shows a list of titles, each with a text that opens with a tap. That keeps an email with
questions, terms or details short on a phone. Clients that can't fold the texts show all of them.

| Desktop                                                                                      | Phone                                                     |
|----------------------------------------------------------------------------------------------|-----------------------------------------------------------|
| ![Questions with the first answer open, and two colored titles, desktop](images/desktop.png) | ![The same questions and titles, phone](images/phone.png) |

## Usage

Put it in a [Column](../../Column/docs/README.md) component, with a `<mj-accordion-element>` for each title and text:

```blade
<mj-column>
    <mj-accordion border="1px solid #dddddd">
        <mj-accordion-element>
            <mj-accordion-title>Lorem ipsum dolor sit amet?</mj-accordion-title>
            <mj-accordion-text>Consectetur adipiscing elit.</mj-accordion-text>
        </mj-accordion-element>
    </mj-accordion>
</mj-column>
```

It renders this, along with the row the column gives it, shortened to its structure:

```html
<table
    cellpadding="0"
    cellspacing="0"
    class="mj-accordion"
    style="width: 100%; border-collapse: collapse; border: 1px solid #dddddd; border-bottom: none; font-family: Ubuntu, Helvetica, Arial, sans-serif;"
>
    <tbody>
        <tr>
            <td style="padding: 0px;">
                <label class="mj-accordion-element" style="font-size: 13px;">
                    <input class="mj-accordion-checkbox" style="display: none;" type="checkbox">
                    <div>
                        <div class="mj-accordion-title">
                            <!-- A table with the title and its icons -->
                        </div>
                        <div class="mj-accordion-content">
                            <!-- A table with the text -->
                        </div>
                    </div>
                </label>
            </td>
        </tr>
    </tbody>
</table>
```

## Attributes

| Attribute                    | Default                                | Description                                                                |
|------------------------------|----------------------------------------|----------------------------------------------------------------------------|
| `border`                     | `2px solid black`                      | Border around the accordion, and below each title and text.                |
| `container-background-color` | None                                   | Color behind the cell the accordion is in, padding included.               |
| `css-class`                  | None                                   | CSS classes to add to the cell the accordion is in.                        |
| `font-family`                | `Ubuntu, Helvetica, Arial, sans-serif` | Fonts of the titles and texts, the first one available being used.         |
| `icon-align`                 | `middle`                               | Position of the icons next to a higher title: `top`, `middle` or `bottom`. |
| `icon-height`                | `32px`                                 | Height of the icons, in pixels or percent.                                 |
| `icon-position`              | `right`                                | Side of the titles the icons are on: `left` or `right`.                    |
| `icon-unwrapped-alt`         | `-`                                    | Text shown in place of the icon of an open element.                        |
| `icon-unwrapped-url`         | A gray minus                           | Address of the icon of an open element. See [Icons](#icons).               |
| `icon-width`                 | `32px`                                 | Width of the icons, in pixels or percent.                                  |
| `icon-wrapped-alt`           | `+`                                    | Text shown in place of the icon of a closed element.                       |
| `icon-wrapped-url`           | A gray plus                            | Address of the icon of a closed element. See [Icons](#icons).              |
| `padding`                    | `10px 25px`                            | Space around the accordion, in pixels or percent.                          |
| `padding-bottom`             | None                                   | Space below the accordion, in place of the one in `padding`.               |
| `padding-left`               | None                                   | Space left of the accordion, in place of the one in `padding`.             |
| `padding-right`              | None                                   | Space right of the accordion, in place of the one in `padding`.            |
| `padding-top`                | None                                   | Space above the accordion, in place of the one in `padding`.               |

The component passes its `border`, `font-family` and everything that starts with `icon-` on to its elements.

`<mj-accordion-element>` can set its own for one title and text:

| Attribute            | Default               | Description                                                  |
|----------------------|-----------------------|--------------------------------------------------------------|
| `background-color`   | None                  | Color behind the title and the text.                         |
| `border`             | That of the accordion | Border below the title and the text.                         |
| `css-class`          | None                  | CSS classes to add to the table row the element is in.       |
| `font-family`        | That of the accordion | Fonts of the title and the text.                             |
| `icon-align`         | That of the accordion | Position of the icon next to a higher title.                 |
| `icon-height`        | That of the accordion | Height of the icon, in pixels or percent.                    |
| `icon-position`      | That of the accordion | Side of the title the icon is on: `left` or `right`.         |
| `icon-unwrapped-alt` | That of the accordion | Text shown in place of the icon while the element is open.   |
| `icon-unwrapped-url` | That of the accordion | Address of the icon while the element is open.               |
| `icon-width`         | That of the accordion | Width of the icon, in pixels or percent.                     |
| `icon-wrapped-alt`   | That of the accordion | Text shown in place of the icon while the element is closed. |
| `icon-wrapped-url`   | That of the accordion | Address of the icon while the element is closed.             |

`<mj-accordion-title>` has these:

| Attribute          | Default             | Description                                                |
|--------------------|---------------------|------------------------------------------------------------|
| `background-color` | None                | Color behind the title and its icon.                       |
| `color`            | None                | Color of the text.                                         |
| `css-class`        | None                | CSS classes to add to the cell the text is in.             |
| `font-family`      | That of the element | Fonts of the text, the first one available being used.     |
| `font-size`        | `13px`              | Size of the text, in pixels.                               |
| `font-weight`      | None                | Thickness of the text, such as `700`.                      |
| `padding`          | `16px`              | Space around the text, in pixels or percent.               |
| `padding-bottom`   | None                | Space below the text, in place of the one in `padding`.    |
| `padding-left`     | None                | Space left of the text, in place of the one in `padding`.  |
| `padding-right`    | None                | Space right of the text, in place of the one in `padding`. |
| `padding-top`      | None                | Space above the text, in place of the one in `padding`.    |

`<mj-accordion-text>` has these:

| Attribute          | Default             | Description                                                               |
|--------------------|---------------------|---------------------------------------------------------------------------|
| `background-color` | None                | Color behind the text.                                                    |
| `color`            | None                | Color of the text.                                                        |
| `css-class`        | None                | CSS classes to add to the cell the text is in.                            |
| `font-family`      | That of the element | Fonts of the text, the first one available being used.                    |
| `font-size`        | `13px`              | Size of the text, in pixels.                                              |
| `font-weight`      | None                | Thickness of the text, such as `700`.                                     |
| `letter-spacing`   | None                | Space between the letters, in pixels or `em`. It can be negative.         |
| `line-height`      | `1`                 | Space between the lines, in pixels, percent or as a multiple of the size. |
| `padding`          | `16px`              | Space around the text, in pixels or percent.                              |
| `padding-bottom`   | None                | Space below the text, in place of the one in `padding`.                   |
| `padding-left`     | None                | Space left of the text, in place of the one in `padding`.                 |
| `padding-right`    | None                | Space right of the text, in place of the one in `padding`.                |
| `padding-top`      | None                | Space above the text, in place of the one in `padding`.                   |

As in MJML, every other attribute is left out of the email.

To give all titles or texts the same style, set defaults for `<mj-accordion-title>` and `<mj-accordion-text>` in an
[Attributes](../../Attributes/docs/README.md) component.

## Opening and closing

Every element starts closed, and opening one leaves the others as they are. A click or tap anywhere in an open element
closes it again, its text included, except on a link. The keyboard can't open one, so don't put anything in a text that
readers can't do without.

This takes no JavaScript, only a hidden checkbox and styles in the head. Classic Outlook, and any client that leaves
those styles out, shows every text below its title, without icons. The styles come from MJML, which wrote them so that
Gmail and Thunderbird show everything too.

To do that, they are meant to make Gmail drop the style tag they are in. That tag also holds the phone styles of other
components, so an [Image](../../Image/docs/README.md) with `fluid-on-mobile` keeps its size in Gmail when the email has
an accordion.

## Icons

The package comes with a plus and a minus, as PNGs of 192 by 192 pixels and less than 1 KB. The default ones are gray,
for a light background. There are white ones for titles with a color behind them:

```blade
<mj-accordion
    icon-unwrapped-url="{{ asset('vendor/mjml/accordion/minus-white.png') }}"
    icon-wrapped-url="{{ asset('vendor/mjml/accordion/plus-white.png') }}"
>
    <mj-accordion-element>
        <mj-accordion-title background-color="#1d3557" color="#ffffff">Lorem ipsum</mj-accordion-title>
        <mj-accordion-text>Dolor sit amet.</mj-accordion-text>
    </mj-accordion-element>
</mj-accordion>
```

Any other image works as well. Each is shown at the `icon-width` and `icon-height`, so make it at least twice as large
to stay sharp on phones.

Emails load the icons from `vendor/mjml/accordion` in the public folder of the app. They are published and served the
same way as those of the [Social](../../Social/docs/README.md#icons) component.

## Contents

Titles and texts can hold HTML, such as `<b>` or a link, and Blade works there as anywhere else, so `{{ $name }}` is
escaped. Don't put a link in a title, as a tap on it opens the page instead of the text.

A title and a text show in the order they are written, so put the title first. An element without one of them gets an
empty one.

Only elements go directly in the component, and only a title and a text in an element, both along with
[Raw](../../Raw/docs/README.md) components. Other text and HTML tags written there are left out, as they are by MJML.

## Fonts

A font named in `font-family` is loaded the same way as for a [Text](../../Text/docs/README.md#fonts) component.

## Email clients

MJML keeps a list of the [email clients that support `<mj-accordion>`](https://mjml.io/compatibility/mj-accordion) and
each of its attributes. It includes the apps of Gmail and Outlook, but not their mobile sites.

## Differences from MJML

The markup is the one MJML 5.4 renders, apart from its whitespace, with these exceptions:

- MJML loads its icons from an image host, and they are white, so they don't show on a light background. Here the app
  serves icons of its own.
- A `font-family` for `<mj-accordion-title>` or `<mj-accordion-text>` in an
  [Attributes](../../Attributes/docs/README.md) component does nothing in MJML. Here it works.
- MJML also drops the elements inside an HTML tag it doesn't know, such as a `<div>`. Here only the tag is left out, and
  the elements stay.
- MJML reports `align` on an accordion, and `border` or anything that starts with `icon-` on a title, as unknown but
  uses them all the same. Here they aren't reported.
- A component inside a title, a text or an HTML comment is rendered, while MJML leaves its tag as text.
