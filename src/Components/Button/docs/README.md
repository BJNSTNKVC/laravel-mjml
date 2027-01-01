# Button

The Button component shows a link as a button that keeps its size and color in every email client, and is easy to tap,
as the space around its text opens the link too.

| Desktop                                                                           | Phone                                                |
|-----------------------------------------------------------------------------------|------------------------------------------------------|
| ![A button below a text, with two more side by side, desktop](images/desktop.png) | ![The same buttons stacked, phone](images/phone.png) |

## Usage

Put it in a [Column](../../Column/docs/README.md) component, with the address it opens in `href`:

```blade
<mj-column>
    <mj-button background-color="#1d3557" border-radius="8px" href="https://example.com/account">
        Open your account
    </mj-button>
</mj-column>
```

It renders, along with the row the column gives it:

```html
<tr>
    <td align="center" style="font-size: 0px; padding: 10px 25px; word-break: break-word;">
        <table
            border="0"
            cellpadding="0"
            cellspacing="0"
            role="presentation"
            style="border-collapse: separate; line-height: 100%;"
        >
            <tbody>
                <tr>
                    <td
                        align="center"
                        bgcolor="#1d3557"
                        role="presentation"
                        style="border: none; border-radius: 8px; cursor: auto; mso-padding-alt: 10px 25px; background: #1d3557;"
                        valign="middle"
                    >
                        <a
                            href="https://example.com/account"
                            style="display: inline-block; background: #1d3557; color: #ffffff; font-family: Ubuntu, Helvetica, Arial, sans-serif; font-size: 13px; font-weight: normal; line-height: 120%; margin: 0; text-decoration: none; text-transform: none; padding: 10px 25px; mso-padding-alt: 0px; border-radius: 8px;"
                            target="_blank"
                        >
                            Open your account
                        </a>
                    </td>
                </tr>
            </tbody>
        </table>
    </td>
</tr>
```

## Attributes

| Attribute                    | Default                                | Description                                                                    |
|------------------------------|----------------------------------------|--------------------------------------------------------------------------------|
| `align`                      | `center`                               | Position of the button in its column: `left`, `center` or `right`.             |
| `background-color`           | `#414141`                              | Color of the button. `none` leaves it without one.                             |
| `border`                     | `none`                                 | Border around the button, such as `1px solid #cccccc`.                         |
| `border-bottom`              | None                                   | Border below the button, in place of the one in `border`.                      |
| `border-left`                | None                                   | Border left of the button, in place of the one in `border`.                    |
| `border-radius`              | `3px`                                  | Rounding of the corners. Classic Outlook keeps them square.                    |
| `border-right`               | None                                   | Border right of the button, in place of the one in `border`.                   |
| `border-top`                 | None                                   | Border above the button, in place of the one in `border`.                      |
| `color`                      | `#ffffff`                              | Color of the text.                                                             |
| `container-background-color` | None                                   | Color behind the cell the button is in, padding included.                      |
| `css-class`                  | None                                   | CSS classes to add to the cell the button is in.                               |
| `font-family`                | `Ubuntu, Helvetica, Arial, sans-serif` | Fonts of the text, the first one available being used.                         |
| `font-size`                  | `13px`                                 | Size of the text, in pixels.                                                   |
| `font-style`                 | None                                   | Style of the text, such as `italic`.                                           |
| `font-weight`                | `normal`                               | Thickness of the text, such as `700`.                                          |
| `height`                     | None                                   | Height of the button, in pixels or percent. See [Size](#size).                 |
| `href`                       | None                                   | Address the button opens.                                                      |
| `inner-padding`              | `10px 25px`                            | Space between the edges of the button and its text, in pixels or percent.      |
| `letter-spacing`             | None                                   | Space between the letters, in pixels or `em`. It can be negative.              |
| `line-height`                | `120%`                                 | Space between the lines, in pixels, percent or as a multiple of the size.      |
| `name`                       | None                                   | `name` of the link.                                                            |
| `padding`                    | `10px 25px`                            | Space around the button, in pixels or percent.                                 |
| `padding-bottom`             | None                                   | Space below the button, in place of the one in `padding`.                      |
| `padding-left`               | None                                   | Space left of the button, in place of the one in `padding`.                    |
| `padding-right`              | None                                   | Space right of the button, in place of the one in `padding`.                   |
| `padding-top`                | None                                   | Space above the button, in place of the one in `padding`.                      |
| `rel`                        | None                                   | `rel` of the link, such as `noopener`.                                         |
| `target`                     | `_blank`                               | Where the link opens.                                                          |
| `text-align`                 | None                                   | Alignment of the text: `left`, `center` or `right`. Centered by default.       |
| `text-decoration`            | `none`                                 | Lines on the text, such as `underline`.                                        |
| `text-transform`             | `none`                                 | Capitalization of the text, such as `uppercase` or `capitalize`.               |
| `title`                      | None                                   | Text shown when the pointer is over the button.                                |
| `vertical-align`             | `middle`                               | Position of the text in a button with a `height`: `top`, `middle` or `bottom`. |
| `width`                      | None                                   | Width of the button, in pixels or percent. As wide as its text by default.     |

As in MJML, every other attribute is left out of the email.

## Size

Without a `width`, the button is as wide as its text and `inner-padding`, and text that doesn't fit the screen wraps
onto more lines. The whole button opens the link, so a larger `inner-padding` also makes it easier to tap. Classic
Outlook shows the same button, but only its text opens the link there.

A `width` in pixels includes the `inner-padding` and the border, and the whole button still opens the link. The button
keeps that width on phones too, so stay below what fits there, such as `280px`, or the email becomes wider than the
screen.

A `width` in percent is a part of the column, less the `padding`. How wide the text has to be isn't known then, so only
the text and its `inner-padding` open the link, not the rest of the button. The same goes for the space a `height` adds
above and below the text. To make a button higher, use a larger `inner-padding` instead.

## Contents

The text can hold HTML, such as `<b>` or a small image, and Blade works there as anywhere else, so `{{ $name }}` is
escaped. Don't put a link in it, as the button is one already.

Without an `href`, or with an empty one, the button is a paragraph that looks the same and opens nothing.

Other components don't belong in a button.

## Fonts

A font named in `font-family` is loaded the same way as for a [Text](../../Text/docs/README.md#fonts) component.

## Email clients

MJML keeps a list of the [email clients that support `<mj-button>`](https://mjml.io/compatibility/mj-button) and each of
its attributes. It includes the apps of Gmail and Outlook, but not their mobile sites.

## Differences from MJML

The markup is the one MJML 5.4 renders, apart from its whitespace. A component written inside a button is rendered,
while MJML leaves its tag as text.
