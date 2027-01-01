# Section

The Section component is a row of the email. It holds the columns and can have a color or an image behind them, either
within the email or across the whole screen.

| Desktop                                                                            | Phone                                                                          |
|------------------------------------------------------------------------------------|--------------------------------------------------------------------------------|
| ![A section with an image above one with two columns, desktop](images/desktop.png) | ![A section with an image above one with two columns, phone](images/phone.png) |

## Usage

Put it in the [Body](../../Body/docs/README.md) component, with at least one column in it:

```blade
<mj-body background-color="#f4f4f4">
    <mj-section
        background-color="#1d3557"
        background-repeat="no-repeat"
        background-size="cover"
        background-url="https://example.com/mountains.png"
        full-width="full-width"
        padding="50px 0"
    >
        <mj-column>
            <mj-text align="center" color="#ffffff" font-size="28px">Hello John Doe!</mj-text>
        </mj-column>
    </mj-section>
    <mj-section background-color="#ffffff">
        <mj-column>
            <mj-text font-size="20px">Lorem ipsum</mj-text>
            <mj-text line-height="1.5">Dolor sit amet, consectetur adipiscing elit...</mj-text>
        </mj-column>
        <mj-column>
            <mj-text font-size="20px">Ut enim</mj-text>
            <mj-text line-height="1.5">Ad minim veniam, quis nostrud exercitation...</mj-text>
        </mj-column>
    </mj-section>
</mj-body>
```

Without its markup for classic Outlook, the second section renders:

```html
<div style="background: #ffffff; background-color: #ffffff; margin: 0px auto; max-width: 600px;">
    <table
        align="center"
        border="0"
        cellpadding="0"
        cellspacing="0"
        role="presentation"
        style="background: #ffffff; background-color: #ffffff; width: 100%;"
    >
        <tbody>
            <tr>
                <td style="direction: ltr; font-size: 0px; padding: 20px 0; text-align: center;">
                    <!-- Your columns -->
                </td>
            </tr>
        </tbody>
    </table>
</div>
```

## Attributes

| Attribute               | Default      | Description                                                                                    |
|-------------------------|--------------|------------------------------------------------------------------------------------------------|
| `background-color`      | None         | Color behind the columns, also shown until the image loads.                                    |
| `background-position`   | `top center` | Position of the image: `left`, `center` or `right` with `top`, `center` or `bottom`, or sizes. |
| `background-position-x` | None         | Horizontal position of the image, in place of the one in `background-position`.                |
| `background-position-y` | None         | Vertical position of the image, in place of the one in `background-position`.                  |
| `background-repeat`     | `repeat`     | Whether the image repeats: `repeat` or `no-repeat`.                                            |
| `background-size`       | `auto`       | Size of the image: `auto`, `cover`, `contain`, or one or two sizes in pixels or percent.       |
| `background-url`        | None         | Address of the image behind the columns.                                                       |
| `border`                | None         | Border around the section, such as `1px solid #000000`.                                        |
| `border-bottom`         | None         | Border below the section, in place of the one in `border`.                                     |
| `border-left`           | None         | Border left of the section, in place of the one in `border`.                                   |
| `border-radius`         | None         | Roundness of the corners. Classic Outlook keeps them square.                                   |
| `border-right`          | None         | Border right of the section, in place of the one in `border`.                                  |
| `border-top`            | None         | Border above the section, in place of the one in `border`.                                     |
| `css-class`             | None         | CSS classes to add to the outermost tag of the section.                                        |
| `direction`             | `ltr`        | Order of the columns: `ltr` or `rtl`.                                                          |
| `full-width`            | None         | `full-width` stretches the background across the whole screen.                                 |
| `gutter`                | None         | Space between the columns, in pixels or percent.                                               |
| `padding`               | `20px 0`     | Space around the columns, in pixels or percent.                                                |
| `padding-bottom`        | None         | Space below the columns, in place of the one in `padding`.                                     |
| `padding-left`          | None         | Space left of the columns, in place of the one in `padding`.                                   |
| `padding-right`         | None         | Space right of the columns, in place of the one in `padding`.                                  |
| `padding-top`           | None         | Space above the columns, in place of the one in `padding`.                                     |
| `text-align`            | `center`     | Alignment of columns that don't fill the section: `left`, `center` or `right`.                 |

As in MJML, every other attribute is left out of the email.

## Width

A section is as wide as the email, and narrower screens use it all. Its left and right padding and border are taken from
that width, so the columns share what is left.

With `full-width="full-width"`, the background color or image spans the whole screen while the columns stay within the
email. The value has to be written out, as in MJML. Just `full-width` does nothing.

## Background image

Set a `background-color` along with the image, since many people have images turned off. Classic Outlook shows the image
too, with a few limits:

- Without a `background-size`, the image always repeats from the top center, whatever the other attributes say.
- With a single size in percent, the image shrinks to fit rather than being cut off.
- Positions in pixels are ignored. The image is centered horizontally or starts at the top instead.

## Order of the columns

On phones, columns stack in the order they are written. To show them the other way around on wider screens, set
`direction="rtl"`:

```blade
<mj-section direction="rtl">
    <mj-column>On the right, or first on a phone</mj-column>
    <mj-column>On the left, or second on a phone</mj-column>
</mj-section>
```

## Classic Outlook

Classic Outlook gets tables of its own around the section. Each class in `css-class` is repeated on them with `-outlook`
at the end, so `css-class="intro"` can be styled there through `.intro-outlook`.

## Contents

[Columns](../../Column/docs/README.md) and [groups](../../Group/docs/README.md) go directly in a section, and sections
can't go in other sections. Text and HTML tags written there are left out, as they are by MJML. Wrap them in a
[Raw](../../Raw/docs/README.md) component to keep them.

To put one background or border behind several sections, put them in a [Wrapper](../../Wrapper/docs/README.md)
component.

HTML comments stay in the email. A component inside one still takes effect, so use a Blade comment (`{{-- --}}`) to
switch it off.

## Email clients

MJML keeps a list of the [email clients that support `<mj-section>`](https://mjml.io/compatibility/mj-section) and each
of its attributes. It includes the apps of Gmail and Outlook, but not their mobile sites.

## Differences from MJML

The markup is the one MJML 5.4 renders, apart from its whitespace, with four exceptions:

- MJML also drops the components inside an HTML tag it doesn't know, such as a `<div>`. Here only the tag is left out,
  and the components stay.
- A component inside an HTML comment is rendered, while MJML leaves its tag as text.
- MJML accepts a `text-padding` attribute without documenting or using it. Here it counts as unknown.
- A `gutter` in a unit other than pixels or percent is read as pixels, and by MJML as percent.
