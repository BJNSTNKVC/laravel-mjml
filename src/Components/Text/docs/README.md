# Text

The Text component holds the words of the email. It gives them the same font, size and line height in every email
client, and leaves the HTML written inside it as it is.

| Desktop                                                                        | Phone                                                             |
|--------------------------------------------------------------------------------|-------------------------------------------------------------------|
| ![A label, a heading, two paragraphs and a quote, desktop](images/desktop.png) | ![The same text wrapped onto more lines, phone](images/phone.png) |

## Usage

Put it in a [Column](../../Column/docs/README.md) component, with text or HTML in it:

```blade
<mj-column>
    <mj-text color="#1d3557" font-size="28px" font-weight="700">Hello John Doe!</mj-text>
    <mj-text font-size="16px" line-height="1.6">
        <p>Lorem ipsum dolor sit amet, <b>consectetur adipiscing</b> elit.</p>
        <p>Ut enim ad minim veniam, <a href="https://example.com">quis nostrud</a> exercitation.</p>
    </mj-text>
</mj-column>
```

The first text renders, along with the row the column gives it:

```html
<tr>
    <td align="left" style="font-size: 0px; padding: 10px 25px; word-break: break-word;">
        <div
            style="font-family: Ubuntu, Helvetica, Arial, sans-serif; font-size: 28px; font-weight: 700; line-height: 1; text-align: left; color: #1d3557;"
        >Hello John Doe!</div>
    </td>
</tr>
```

## Attributes

| Attribute                    | Default                                | Description                                                                 |
|------------------------------|----------------------------------------|-----------------------------------------------------------------------------|
| `align`                      | `left`                                 | Alignment of the text: `left`, `right`, `center` or `justify`.              |
| `color`                      | `#000000`                              | Color of the text.                                                          |
| `container-background-color` | None                                   | Color behind the cell the text is in, padding included.                     |
| `css-class`                  | None                                   | CSS classes to add to the cell the text is in.                              |
| `font-family`                | `Ubuntu, Helvetica, Arial, sans-serif` | Fonts of the text, the first one available being used.                      |
| `font-size`                  | `13px`                                 | Size of the text, in pixels.                                                |
| `font-style`                 | None                                   | Style of the text, such as `italic`.                                        |
| `font-weight`                | None                                   | Thickness of the text, such as `700`.                                       |
| `height`                     | None                                   | Height of the text, in pixels or percent. Classic Outlook gets it too.      |
| `letter-spacing`             | None                                   | Space between the letters, in pixels or `em`. It can be negative.           |
| `line-height`                | `1`                                    | Space between the lines, in pixels, percent or as a multiple of the size.   |
| `padding`                    | `10px 25px`                            | Space around the text, in pixels or percent.                                |
| `padding-bottom`             | None                                   | Space below the text, in place of the one in `padding`.                     |
| `padding-left`               | None                                   | Space left of the text, in place of the one in `padding`.                   |
| `padding-right`              | None                                   | Space right of the text, in place of the one in `padding`.                  |
| `padding-top`                | None                                   | Space above the text, in place of the one in `padding`.                     |
| `text-decoration`            | None                                   | Lines on the text, such as `underline` or `line-through`.                   |
| `text-transform`             | None                                   | Capitalization of the text, such as `uppercase` or `capitalize`.            |

As in MJML, every other attribute is left out of the email. MJML also accepts `background-color` and `vertical-align`,
but doesn't use them.

## Contents

Whatever is written inside the component goes into the email as it is, apart from
[spaces readers never see](../../../../docs/sending-emails.md#size). Blade works there as anywhere else, so
`{{ $name }}` is escaped and `@foreach` repeats what it holds:

```blade
<mj-text>
    <p>Hello {{ $user->name }},</p>
    @foreach($orders as $order)
        <p>{{ $order->number }}: {{ $order->total }}</p>
    @endforeach
</mj-text>
```

The HTML isn't checked or changed, so close every tag you open. Paragraphs keep the margins email clients give them,
`13px` above and below unless the head sets others.

Other components don't belong in a text.

## Fonts

Open Sans, Droid Sans, Lato, Roboto and Ubuntu are loaded from Google Fonts when the email uses them in a
`font-family`, as MJML does. With the default `font-family`, that means Ubuntu, with Helvetica and Arial for clients
that don't load web fonts. Other fonts are loaded with the [Font](../../Font/docs/README.md) component, which also
explains how to change the list for the whole app.

## Height

A `height` sets the height of the text in every email client, classic Outlook included, which gets a table cell of that
height around the text. Text longer than that isn't cut off, but runs over what comes below.

## Email clients

MJML keeps a list of the [email clients that support `<mj-text>`](https://mjml.io/compatibility/mj-text) and each of its
attributes. It includes the apps of Gmail and Outlook, but not their mobile sites.

## Differences from MJML

The markup is the one MJML 5.4 renders, apart from its whitespace. A component written inside a text is rendered,
while MJML leaves its tag as text.
