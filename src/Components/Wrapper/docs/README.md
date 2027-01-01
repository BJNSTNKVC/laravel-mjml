# Wrapper

The Wrapper component joins several sections into one block. They share the background and border of the wrapper, with
the same space between each of them.

| Desktop                                                               | Phone                                                             |
|-----------------------------------------------------------------------|-------------------------------------------------------------------|
| ![Three sections on one dark background, desktop](images/desktop.png) | ![Three sections on one dark background, phone](images/phone.png) |

## Usage

Put it in the [Body](../../Body/docs/README.md) component, with [Sections](../../Section/docs/README.md) in it:

```blade
<mj-body>
    <mj-wrapper background-color="#1d3557" gap="15px" padding="20px">
        <mj-section background-color="#ffffff">
            <mj-column>
                <mj-text font-size="20px">Hello John Doe!</mj-text>
                <mj-text line-height="1.5">Lorem ipsum dolor sit amet, consectetur adipiscing elit...</mj-text>
            </mj-column>
        </mj-section>
        <mj-section background-color="#ffffff">
            <mj-column>
                <mj-text font-size="20px">Ut enim</mj-text>
                <mj-text line-height="1.5">Ad minim veniam, quis nostrud exercitation...</mj-text>
            </mj-column>
            <mj-column>
                <mj-text font-size="20px">Duis aute</mj-text>
                <mj-text line-height="1.5">Irure dolor in reprehenderit in voluptate...</mj-text>
            </mj-column>
        </mj-section>
        <mj-section padding="0">
            <mj-column>
                <mj-text align="center" color="#ffffff">Sent to john@example.com</mj-text>
            </mj-column>
        </mj-section>
    </mj-wrapper>
</mj-body>
```

Without its markup for classic Outlook, the wrapper renders:

```html
<div style="background: #1d3557; background-color: #1d3557; margin: 0px auto; max-width: 600px;">
    <table
        align="center"
        border="0"
        cellpadding="0"
        cellspacing="0"
        role="presentation"
        style="background: #1d3557; background-color: #1d3557; width: 100%;"
    >
        <tbody>
            <tr>
                <td style="direction: ltr; font-size: 0px; padding: 20px; text-align: center;">
                    <!-- Your sections -->
                </td>
            </tr>
        </tbody>
    </table>
</div>
```

## Attributes

| Attribute               | Default      | Description                                                                                    |
|-------------------------|--------------|------------------------------------------------------------------------------------------------|
| `background-color`      | None         | Color behind the sections, also shown until the image loads.                                   |
| `background-position`   | `top center` | Position of the image: `left`, `center` or `right` with `top`, `center` or `bottom`, or sizes. |
| `background-position-x` | None         | Horizontal position of the image, in place of the one in `background-position`.                |
| `background-position-y` | None         | Vertical position of the image, in place of the one in `background-position`.                  |
| `background-repeat`     | `repeat`     | Whether the image repeats: `repeat` or `no-repeat`.                                            |
| `background-size`       | `auto`       | Size of the image: `auto`, `cover`, `contain`, or one or two sizes in pixels or percent.       |
| `background-url`        | None         | Address of the image behind the sections.                                                      |
| `border`                | None         | Border around the wrapper, such as `1px solid #000000`.                                        |
| `border-bottom`         | None         | Border below the wrapper, in place of the one in `border`.                                     |
| `border-left`           | None         | Border left of the wrapper, in place of the one in `border`.                                   |
| `border-radius`         | None         | Roundness of the corners. Classic Outlook keeps them square.                                   |
| `border-right`          | None         | Border right of the wrapper, in place of the one in `border`.                                  |
| `border-top`            | None         | Border above the wrapper, in place of the one in `border`.                                     |
| `css-class`             | None         | CSS classes to add to the outermost tag of the wrapper.                                        |
| `direction`             | `ltr`        | Direction of [Raw](../../Raw/docs/README.md) contents: `ltr` or `rtl`.                         |
| `full-width`            | None         | `full-width` stretches the background across the whole screen.                                 |
| `gap`                   | None         | Space between the sections, in pixels.                                                         |
| `padding`               | `20px 0`     | Space around the sections, in pixels or percent.                                               |
| `padding-bottom`        | None         | Space below the sections, in place of the one in `padding`.                                    |
| `padding-left`          | None         | Space left of the sections, in place of the one in `padding`.                                  |
| `padding-right`         | None         | Space right of the sections, in place of the one in `padding`.                                 |
| `padding-top`           | None         | Space above the sections, in place of the one in `padding`.                                    |
| `text-align`            | `center`     | Alignment of [Raw](../../Raw/docs/README.md) contents: `left`, `center` or `right`.            |

As in MJML, every other attribute is left out of the email. `direction` and `text-align` don't reach the sections, as
each section has its own.

## Width

A wrapper is as wide as the email, and narrower screens use it all. Its left and right padding and border are taken from
that width, so the sections inside are narrower than those next to the wrapper.

With `full-width="full-width"`, the background color or image spans the whole screen while the sections stay within the
email, even those with a `full-width` of their own. The value has to be written out, as in MJML. Just `full-width` does
nothing.

## Gap

Without a `gap`, the sections touch, apart from their own padding. With one, that much of the wrapper's background shows
between each two of them:

```blade
<mj-wrapper gap="15px">
    <mj-section>...</mj-section>
    <mj-section>...</mj-section>
</mj-wrapper>
```

The space goes above each section, unless it is the first thing in the wrapper. As in MJML, a first section with an HTML
comment or a [Raw](../../Raw/docs/README.md) component before it therefore gets one too. Blade comments don't count.

## Background image

An image behind a wrapper works like [one behind a section](../../Section/docs/README.md#background-image), with the
same limits in classic Outlook. Outlook has trouble with two backgrounds on top of each other, so avoid these:

- A `background-url` on both the wrapper and a section in it, which classic Outlook doesn't support.
- A `background-color` on the wrapper with a `background-url` on a section in it. Classic Outlook shows the color over
  the image.

## Classic Outlook

Classic Outlook gets a table of its own around the wrapper, with a row for each section. Each class in `css-class` is
repeated on that table with `-outlook` at the end, so `css-class="card"` can be styled there through `.card-outlook`.

## Contents

[Sections](../../Section/docs/README.md) and [heroes](../../Hero/docs/README.md) go directly in a wrapper, and wrappers
can't go in other wrappers. Text and HTML tags written there are left out, as they are by MJML. Wrap them in a
[Raw](../../Raw/docs/README.md) component to keep them.

HTML comments stay in the email. A component inside one still takes effect, so use a Blade comment (`{{-- --}}`) to
switch it off.

## Email clients

MJML keeps a list of the [email clients that support `<mj-wrapper>`](https://mjml.io/compatibility/mj-wrapper) and each
of its attributes. It includes the apps of Gmail and Outlook, but not their mobile sites.

## Differences from MJML

The markup is the one MJML 5.4 renders, apart from its whitespace, with three exceptions:

- MJML also drops the components inside an HTML tag it doesn't know, such as a `<div>`. Here only the tag is left out,
  and the components stay.
- A component inside an HTML comment is rendered, while MJML leaves its tag as text.
- MJML accepts the `gutter` and `text-padding` attributes without documenting them, and neither changes a wrapper. Here
  they count as unknown.
