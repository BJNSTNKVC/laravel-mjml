# Raw

The Raw component lets HTML through as it is, for anything the other components don't cover, such as a tracking pixel
or a snippet from another service. It works in the head, in the body and before the document starts.

## Usage

Put it where the HTML should end up:

```blade
<mjml>
    <mj-head>
        <mj-raw>
            <meta name="color-scheme" content="light dark">
        </mj-raw>
    </mj-head>
    <mj-body>
        <mj-section>
            ...
        </mj-section>
        <mj-raw>
            <img src="https://example.com/open.gif?id={{ $id }}" alt="" width="1" height="1">
        </mj-raw>
    </mj-body>
</mjml>
```

This renders, shortened to its structure:

```html
<!doctype html>
<html lang="und" dir="auto">
    <head>
        <!-- The settings and styles every email has -->
        <meta name="color-scheme" content="light dark">
    </head>
    <body>
        <div>
            <!-- The section -->
            <img src="https://example.com/open.gif?id=1" alt="" width="1" height="1">
        </div>
    </body>
</html>
```

## Attributes

| Attribute  | Default | Description                                                          |
|------------|---------|----------------------------------------------------------------------|
| `position` | None    | Set to `file-start` to put the contents before the document starts.  |

As in MJML, every other attribute is left out of the email.

## Where it goes

Nothing is added around the contents, so they have to fit the place they are in:

| Inside                                      | What the contents become                                          |
|---------------------------------------------|-------------------------------------------------------------------|
| [Head](../../Head/docs/README.md)           | The last part of the `<head>`, after the styles of the email.     |
| [Body](../../Body/docs/README.md)           | A part of the email between the sections, as wide as the screen.  |
| [Section](../../Section/docs/README.md)     | A part between the columns, which share the width without it.     |
| [Column](../../Column/docs/README.md)       | Rows of the column's table, so start them with `<tr>` and `<td>`. |
| [Hero](../../Hero/docs/README.md)           | Rows of the hero's table, so start them with `<tr>` and `<td>`.   |
| [Social](../../Social/docs/README.md)       | Contents between the networks, or rows of the table in a list.    |
| [Navbar](../../Navbar/docs/README.md)       | Contents between the links, or a cell in classic Outlook only.    |
| [Accordion](../../Accordion/docs/README.md) | Rows of its table, or contents next to the title of an element.   |

In a column, that looks like this:

```blade
<mj-column>
    <mj-text>Hello John Doe!</mj-text>
    <mj-raw>
        <tr>
            <td align="center">
                <progress value="70" max="100"></progress>
            </td>
        </tr>
    </mj-raw>
</mj-column>
```

To add HTML to the words of the email, write it in a [Text](../../Text/docs/README.md) component instead.

## Before the document

Some services read instructions from the top of the file. Put those directly inside `<mjml>`, with `position` set to
`file-start`:

```blade
<mjml>
    <mj-raw position="file-start">
        <!-- campaign: welcome -->
    </mj-raw>
    <mj-body>
        ...
    </mj-body>
</mjml>
```

```html
<!-- campaign: welcome -->
<!doctype html>
<html lang="und" dir="auto">
    ...
</html>
```

With more than one, each starts on a line of its own, in the order they are written. In the head and the body,
`position` changes nothing. Without it, a Raw component directly inside `<mjml>` is left out, as it is by MJML.

## Contents

The HTML isn't checked or changed, so close every tag you open. Only the
[spaces readers never see](../../../../docs/sending-emails.md#size) are left out, as in the rest of the email.

Blade still works there, so `{{ $id }}` prints a value and escapes it. Print a snippet kept in a variable with
`{!! $snippet !!}`, and only when you trust where it comes from.

Services with placeholders of their own often write them in the same braces. Put an `@` before those, or wrap all of
them in `@verbatim`, to leave them for the service:

```blade
<mj-raw>
    <a href="@{{ unsubscribe_url }}">Unsubscribe</a>
</mj-raw>
```

## Differences from MJML

The contents are the ones MJML 5.4 renders, apart from their whitespace. Three things differ:

- A component written inside is rendered, while MJML leaves its tag as text.
- A `position` set in `<mj-attributes>` counts, while MJML only reads the one on the tag itself.
- The `<!-- htmlmin:ignore -->` comments of MJML don't keep the spaces between them. Use `<pre>` or a `white-space`
  style for text that shows its spaces.
