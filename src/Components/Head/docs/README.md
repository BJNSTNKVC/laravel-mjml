# Head

The Head component holds everything that applies to the whole email rather than to one place in it: its
[title](../../Title/docs/README.md), [preview](../../Preview/docs/README.md), [fonts](../../Font/docs/README.md),
[breakpoint](../../Breakpoint/docs/README.md), [styles](../../Style/docs/README.md), the
[defaults](../../Attributes/docs/README.md) its components share and the
[attributes](../../HtmlAttributes/docs/README.md) to add to its HTML. Readers don't see any of it as content.

## Usage

Put it directly inside `<x-mjml>`, usually before the body:

```blade
<x-mjml lang="en">
    <x-mj-head>
        <x-mj-title>Welcome, John Doe</x-mj-title>
        <x-mj-attributes>
            <x-mj-text color="#333333" />
        </x-mj-attributes>
        <x-mj-raw>
            <meta name="color-scheme" content="light dark">
        </x-mj-raw>
    </x-mj-head>
    <x-mj-body>
        ...
    </x-mj-body>
</x-mjml>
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

| Component                | Description                                          |
|--------------------------|------------------------------------------------------|
| `<x-mj-attributes>`      | Defaults for the attributes of other components.     |
| `<x-mj-breakpoint>`      | Screen width below which columns stack.              |
| `<x-mj-font>`            | Font to load from a URL.                             |
| `<x-mj-html-attributes>` | Attributes to add to elements of the finished email. |
| `<x-mj-preview>`         | Text inboxes show next to the subject.               |
| `<x-mj-raw>`             | HTML to add as it is, at the end of the `<head>`.    |
| `<x-mj-style>`           | CSS for the whole email.                             |
| `<x-mj-title>`           | Title of the email, read out by screen readers.      |

Text and HTML tags written directly inside `<x-mj-head>` are left out, as they are by MJML. Wrap them in a
[Raw](../../Raw/docs/README.md) component to keep them.

HTML comments stay in the email, including the conditional ones only Outlook reads:

```blade
<x-mj-head>
    <!--[if mso]>
        <style type="text/css">
            p { margin: 0; }
        </style>
    <![endif]-->
</x-mj-head>
```

A component inside an HTML comment still takes effect. To switch one off, use a Blade comment (`{{-- --}}`) instead.

## Attributes

It has none. As in MJML, every attribute is left out of the email.

## More than one

Only the first `<x-mj-head>` of an email counts, and any other is left out. When a layout already has one, let each
email add to it through a section or a slot:

```blade
<x-mj-head>
    <x-mj-title>{{ $title }}</x-mj-title>
    @yield('head')
</x-mj-head>
```

## Differences from MJML

The contents are the ones MJML 5.4 renders, apart from their whitespace. A component inside an HTML comment is
rendered there, while MJML leaves its tag as text.
