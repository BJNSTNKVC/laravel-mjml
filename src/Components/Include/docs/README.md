# Include

The Include component loads an MJML, CSS or HTML file into an email, for parts several emails share. The file stays as it
is, so MJML itself, its editor and Blade emails can all use the same one.

## Usage

Put it where the contents of the file belong, with the path from the folder of the view:

```blade
{{-- resources/views/mail/welcome.blade.php --}}
<mjml>
    <mj-head>
        <mj-include path="./partials/styles.css" type="css" />
    </mj-head>
    <mj-body>
        <mj-section>
            ...
        </mj-section>
        <mj-include path="./partials/footer.mjml" />
    </mj-body>
</mjml>
```

```html
<!-- resources/views/mail/partials/footer.mjml -->
<mj-section>
  <mj-column>
    <mj-text align="center">123 Main Street</mj-text>
  </mj-column>
</mj-section>
```

The email renders as if the footer was written in it, so columns from a file share the width with those around them.

## Attributes

| Attribute    | Default | Description                                                                         |
|--------------|---------|-------------------------------------------------------------------------------------|
| `css-inline` | None    | Set it to `inline` to put the CSS of the file on the elements, instead of the head. |
| `data`       | None    | Values for the [variables in the file](#data), as an array by name.                 |
| `path`       | None    | Path of the file, from the folder of the view. Required.                            |
| `type`       | `mjml`  | What the file holds: `mjml`, `css` or `html`.                                       |

As in MJML, any other `type` counts as `mjml`, and every other attribute is left out of the email.

## Paths

A path starts at the folder of the view the component is in, also when that view is a partial of another one. `../` goes
up a folder. Files can include others, with paths that start at their own folder.

Emails rendered from a string have no folder. Their paths start at the root of the app.

Never use a path that comes from users. It can lead to any file the app can read.

## Where it goes

| File             | Where its contents go                                                                         |
|------------------|-----------------------------------------------------------------------------------------------|
| Without `<mjml>` | In place of the component, as if they were written there.                                     |
| With `<mjml>`    | What is in its `<mj-body>` in place of the component, what is in its `<mj-head>` in the head. |
| `type="css"`     | At the end of the head, in a [Style](../../Style/docs/README.md) component.                   |
| `type="html"`    | In place of the component, in a [Raw](../../Raw/docs/README.md) component.                    |

That way a file can bring the styles, fonts and defaults it needs, wherever it is included. Those of a file in the body
go after everything the email has in its own head, so they win over it.

## Data

Pass the values a file needs in `:data`, by name:

```html
<!-- resources/views/mail/partials/footer.mjml -->
<mj-section>
  <mj-column>
    <mj-text align="center">{{ company }}, {{ address.city }}</mj-text>
    <mj-button href="{{ url }}">Contact us</mj-button>
  </mj-column>
</mj-section>
```

```blade
<mj-include
    path="./partials/footer.mjml"
    :data="['company' => $company, 'address' => $address, 'url' => $url]"
/>
```

| In the file                      | In the email                                                         |
|----------------------------------|----------------------------------------------------------------------|
| `{{ company }}`                  | The value, escaped as Blade does. `{{ $company }}` works too.        |
| `{{ address.city }}`             | A value in an array or object, or nothing when it isn't in there.    |
| `{{{ terms }}}`, `{!! terms !!}` | The value as HTML, without escaping it. Never use it for user input. |

It works in texts, in HTML and in the attributes of components, also in the files that this one includes. These stay as
they are:

- Names that aren't in `:data`, so the service that sends the emails can fill in its own `{{ unsubscribe_url }}`.
- Loops, conditions, filters and function calls. Nothing in a file ever runs as Blade or PHP.
- Files with `type="css"`, and the `path` of an `<mj-include>` in a file.

The file only gets what is in `:data`, not the other variables of the view. A value that isn't text, such as a whole
array, is an error.

## Or a Blade partial

A file can only show values, and use MJML's components and the class components the app registers. A view has none of
these limits, and goes in an email with [`@include`](../../../../docs/writing-emails.md#partials):

| Use            | For                                                                         |
|----------------|-----------------------------------------------------------------------------|
| `<mj-include>` | Files that have to stay MJML, CSS or HTML, as something else uses them too. |
| `@include`     | Everything else, above all parts with loops or conditions.                  |

A file is read each time the email renders, and has to be on the server that does so.

## Mistakes

An email with a file that is missing, that includes itself or that can't be read doesn't render. The error names the
file:

```
resources/views/mail/partials/footer.mjml: Line 4 includes logo.mjml, which does not exist.
```

Smaller mistakes are [reported](../../../../docs/finding-mistakes.md) like those in views, with their line in the file.

## Differences from MJML

The contents render as by MJML 5.4, with these exceptions:

- MJML only loads files once `ignoreIncludes` is turned off, and none outside of the folder of the email without its
  `includePath`. Here any file works.
- MJML has no `data`, and leaves everything between braces as it is.
- MJML leaves a comment in the email in place of a missing file. Here it is an error.
- MJML doesn't take a file for one with `<mjml>` when that tag has attributes. Here it does.
- MJML ends up with two heads when a file with just an `<mj-head>` is included next to the one of the email, and drops
  one. Here they are joined.
