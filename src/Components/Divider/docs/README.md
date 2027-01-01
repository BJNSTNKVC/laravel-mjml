# Divider

The Divider component draws a horizontal line that has the same length, color and alignment in every email client,
classic Outlook included.

| Desktop                                                                                       | Phone                                                           |
|-----------------------------------------------------------------------------------------------|-----------------------------------------------------------------|
| ![A short thick line, a thin one and a dashed one between texts, desktop](images/desktop.png) | ![The same lines, two of them shorter, phone](images/phone.png) |

## Usage

Put it between two other components in a [Column](../../Column/docs/README.md) component:

```blade
<mj-column>
    <mj-text font-size="28px" font-weight="700">Hello John Doe!</mj-text>
    <mj-divider align="left" border-color="#e63946" width="100px" />
    <mj-text font-size="16px" line-height="1.6">Lorem ipsum dolor sit amet...</mj-text>
    <mj-divider border-color="#cccccc" border-width="1px" />
    <mj-text>Ut enim ad minim veniam</mj-text>
</mj-column>
```

The second divider renders, along with the row the column gives it:

```html
<tr>
    <td align="center" style="font-size: 0px; padding: 10px 25px; word-break: break-word;">
        <p style="border-top: solid 1px #cccccc; font-size: 1px; margin: 0px auto; width: 100%;"></p>
        <!--[if mso | IE]>
            <table
                align="center"
                border="0"
                cellpadding="0"
                cellspacing="0"
                role="presentation"
                style="border-top: solid 1px #cccccc; font-size: 1px; margin: 0px auto; width: 550px;"
                width="550px"
            >
                <tr>
                    <td style="height: 0; line-height: 0;">&nbsp;</td>
                </tr>
            </table>
        <![endif]-->
    </td>
</tr>
```

## Attributes

| Attribute                    | Default     | Description                                                            |
|------------------------------|-------------|------------------------------------------------------------------------|
| `align`                      | `center`    | Position of a line shorter than its column: `left`, `center`, `right`. |
| `border-color`               | `#000000`   | Color of the line.                                                     |
| `border-style`               | `solid`     | Style of the line, such as `dashed` or `dotted`.                       |
| `border-width`               | `4px`       | Thickness of the line, in pixels.                                      |
| `container-background-color` | None        | Color behind the cell the line is in, padding included.                |
| `css-class`                  | None        | CSS classes to add to the cell the line is in.                         |
| `padding`                    | `10px 25px` | Space around the line, in pixels or percent.                           |
| `padding-bottom`             | None        | Space below the line, in place of the one in `padding`.                |
| `padding-left`               | None        | Space left of the line, in place of the one in `padding`.              |
| `padding-right`              | None        | Space right of the line, in place of the one in `padding`.             |
| `padding-top`                | None        | Space above the line, in place of the one in `padding`.                |
| `width`                      | `100%`      | Length of the line, in pixels or percent.                              |

As in MJML, every other attribute is left out of the email.

## Width

A `width` in percent is a part of what the left and right padding leave of the column. For a line from one edge of the
column to the other, set `padding="10px 0"`.

One in pixels stays the same on every screen, so keep it below the width of a phone.

Classic Outlook gets the length in pixels, worked out from the width of the column. As in MJML, it drops the decimals of
a percentage and reads a left or right padding in percent as pixels, so both are best written in whole pixels when the
exact length matters there. It draws the line over the full width when the `width` is in any other unit.

## Email clients

MJML keeps a list of the [email clients that support `<mj-divider>`](https://mjml.io/compatibility/mj-divider) and each
of its attributes. It includes the apps of Gmail and Outlook, but not their mobile sites.

## Differences from MJML

The markup is the one MJML 5.4 renders, apart from its whitespace. Anything written inside a divider is left out in
both. Where MJML gives classic Outlook a length with a rounding error, such as `194.70000000000002px`, this package
writes `194.7px`.
