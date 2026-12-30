# MJML

The MJML component is the root of every email. It turns everything inside it into a complete HTML document, with the
language and reading direction of the email, and the styles and settings email clients need to show it the same way.

## Usage

Start the email with it, and put everything else inside:

```blade
<mjml lang="en" dir="ltr">
    <mj-body>
        <mj-section>
            <mj-column>
                <mj-text>Hello John Doe!</mj-text>
            </mj-column>
        </mj-section>
    </mj-body>
</mjml>
```

This renders, shortened to its structure:

```html
<!doctype html>
<html lang="en" dir="ltr" xmlns="http://www.w3.org/1999/xhtml" xmlns:v="..." xmlns:o="...">
    <head>
        <title></title>
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <style type="text/css">...</style>
    </head>
    <body style="word-spacing: normal;">
        <div lang="en" dir="ltr" role="article" aria-roledescription="email" style="word-spacing: normal;">
            <!-- Your content -->
        </div>
    </body>
</html>
```

An email has exactly one. The other components take their width from the ones around them, which is only known once the
whole email is, so without it they don't render.

## Attributes

| Attribute | Default | Description                                                                             |
|-----------|---------|-----------------------------------------------------------------------------------------|
| `owa`     | None    | Set to `desktop` to show the desktop version in older, self-hosted Outlook.com inboxes. |
| `lang`    | `und`   | Language the email is written in, such as `es`. `und` stands for an unknown one.        |
| `dir`     | `auto`  | Direction the email is read in: `ltr`, `rtl` or `auto`.                                 |
| `theme`   | None    | [Theme](../../../../docs/theming.md) of the email, instead of the one of the app.       |

An empty attribute counts as a missing one. As in MJML, every other attribute is left out of the email.

The `owa` attribute changes how columns are laid out, so an email without columns is the same with or without it.

## Language and direction

Screen readers pick their voice by the language, so set it in every email. To follow the locale of your app, or the one
a Mailable is sent in, pass it along:

```blade
<mjml :lang="str_replace('_', '-', app()->getLocale())">
    ...
</mjml>
```

With `auto`, the email client works out the direction from the text. Set `dir="rtl"` for Arabic, Hebrew and other
languages read from right to left.

Both are set on the `<html>` tag and once more around the content, since webmail clients remove the first.

## Contents

Everything readers see goes in the [Body](../../Body/docs/README.md) component. Next to the head and the body, only a
[Raw](../../Raw/docs/README.md#before-the-document) component belongs directly inside `<mjml>`, for what has to come
before the document. Anything else written there is left out, as it is by MJML.

## Title, preview, fonts and styles

Whatever applies to the whole email, such as its [title](../../Title/docs/README.md),
[preview](../../Preview/docs/README.md), [fonts](../../Font/docs/README.md) and [styles](../../Style/docs/README.md),
goes in the [Head](../../Head/docs/README.md) component.

Open Sans, Droid Sans, Lato, Roboto and Ubuntu are loaded from Google Fonts when the body uses them in a `font-family`,
as MJML does. The [Text](../../Text/docs/README.md) component uses Ubuntu unless it sets a font of its own. Other fonts
are loaded with the [Font](../../Font/docs/README.md) component. The app can also
[change the list](../../Font/docs/README.md#fonts-for-every-email) for all of its emails.

## Phones

Emails adapt to phones with nothing set: from 480 pixels up, columns sit side by side, and below that they stack and
take the whole width. The email is written for the phone first, so clients that ignore media queries show the stacked
version, apart from classic Outlook, which gets tables of its own. To change the 480 pixels, use the
[Breakpoint](../../Breakpoint/docs/README.md) component, or set them
[for every email](../../Breakpoint/docs/README.md#for-every-email).

Components that change on phones, such as images that fill the screen, add their styles to the head of the email. Each
kind of component adds them once, however often it is used, after the media queries of the columns and before the
styles of the [Head](../../Head/docs/README.md).

## Classic Outlook

Classic Outlook for Windows lays emails out with Word, which ignores most of the CSS other clients follow. The
components write tables for it in conditional comments that only Outlook reads, so columns stay side by side and
backgrounds show there too, with nothing written by hand.

As MJML does, the MJML component removes the spaces between the tags in those comments and joins neighbouring ones into
one, which keeps the email smaller.

## Size

Gmail cuts off emails over 102 KB. To stay below that for longer, the MJML component leaves out the spaces and line
breaks readers never see. Text that shows them keeps them. See
[Sending emails](../../../../docs/sending-emails.md#size) for which text that is and how to check the size.

## Differences from MJML

The document is the one MJML 5.4 makes, apart from its whitespace, which MJML only reduces with its `minify` option.
MJML refuses an email without a body, while here it comes out empty and is
[reported](../../../../docs/finding-mistakes.md), unless the package is set to be strict. The `theme` attribute isn't part
of MJML.
