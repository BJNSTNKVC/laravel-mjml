# Head

The Head component holds everything that applies to the whole email rather than to one place in it: its
[title](../../Title/docs/README.md), [preview](../../Preview/docs/README.md), [fonts](../../Font/docs/README.md),
[breakpoint](../../Breakpoint/docs/README.md), [styles](../../Style/docs/README.md), the
[defaults](../../Attributes/docs/README.md) its components share and the
[attributes](../../HtmlAttributes/docs/README.md) to add to its HTML. Readers don't see any of it as content.

## Usage

Put it directly inside `<mjml>`, usually before the body:

```blade
<mjml lang="en">
    <mj-head>
        <mj-title>Welcome, John Doe</mj-title>
        <mj-attributes>
            <mj-text color="#333333" />
        </mj-attributes>
        <mj-raw>
            <meta name="color-scheme" content="light dark">
        </mj-raw>
    </mj-head>
    <mj-body>
        ...
    </mj-body>
</mjml>
```

This renders, shortened to its structure:

```html
<!doctype html>
<html lang="en" dir="auto">
    <head>
        <title>Welcome, John Doe</title>
        <!-- The settings and styles every email has -->
        <meta name="color-scheme" content="light dark">
    </head>
    <body>...</body>
</html>
```

An email doesn't need one. Without it, the document still has the settings and styles email clients need.

## Contents

The components that go in it are:

| Component              | Description                                          |
|------------------------|------------------------------------------------------|
| `<mj-attributes>`      | Defaults for the attributes of other components.     |
| `<mj-breakpoint>`      | Screen width below which columns stack.              |
| `<mj-font>`            | Font to load from a URL.                             |
| `<mj-html-attributes>` | Attributes to add to elements of the finished email. |
| `<mj-preview>`         | Text inboxes show next to the subject.               |
| `<mj-raw>`             | HTML to add as it is, at the end of the `<head>`.    |
| `<mj-style>`           | CSS for the whole email.                             |
| `<mj-title>`           | Title of the email, read out by screen readers.      |

Text and HTML tags written directly inside `<mj-head>` are left out, as they are by MJML. Wrap them in a
[Raw](../../Raw/docs/README.md) component to keep them.

HTML comments stay in the email, including the conditional ones only Outlook reads:

```blade
<mj-head>
    <!--[if mso]>
        <style type="text/css">
            p { margin: 0; }
        </style>
    <![endif]-->
</mj-head>
```

A component inside an HTML comment still takes effect. To switch one off, use a Blade comment (`{{-- --}}`) instead.

## Attributes

It has none. As in MJML, every attribute is left out of the email.

## More than one

Only the first `<mj-head>` of an email counts, and any other is left out. When a layout already has one, let each
email add to it through a section or a slot:

```blade
<mj-head>
    <mj-title>{{ $title }}</mj-title>
    @yield('head')
</mj-head>
```

## Differences from MJML

The contents are the ones MJML 5.4 renders, apart from their whitespace. A component inside an HTML comment is
rendered there, while MJML leaves its tag as text.
