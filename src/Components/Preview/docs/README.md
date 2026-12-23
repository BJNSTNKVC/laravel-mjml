# Preview

The Preview component sets the text inboxes show next to the subject. Without one, they take whatever the email starts
with, which is often the description of a logo or a link to the web version.

## Usage

Put it in the [Head](../../Head/docs/README.md):

```blade
<x-mjml lang="en">
    <x-mj-head>
        <x-mj-preview>Your order is on its way, {{ $name }}.</x-mj-preview>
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
        <!-- The settings and styles every email has -->
    </head>
    <body>
        <div style="display: none; font-size: 1px; color: #ffffff; line-height: 1px; max-height: 0px; max-width: 0px; opacity: 0; overflow: hidden;">Your order is on its way, John Doe.</div>
        <div lang="en" dir="auto" role="article" aria-roledescription="email">
            <!-- Your content -->
        </div>
    </body>
</html>
```

Inboxes read the email from the top, so the preview comes before everything else in the body. It is hidden once the
email is open, from screen readers too, so don't put anything there that the email itself doesn't say.

## Attributes

It has none. As in MJML, every attribute is left out of the email.

## Contents

Write plain text. Inboxes only show the words, so tags such as `<b>` change nothing there. `{{ $name }}` prints a value
and escapes it, as anywhere else in Blade.

## Length

How much of the preview shows depends on the inbox and the screen, so start with what matters most. When there is room
left after a short one, many inboxes go on with the first words of the email. To keep those out, fill the rest with
characters that don't show:

```blade
<x-mj-preview>
    Your order is on its way.{!! str_repeat('&#847;&zwnj;&nbsp;', 80) !!}
</x-mj-preview>
```

## More than one

The last `<x-mj-preview>` in the head counts, even when it is empty. A layout can start with a preview for every email,
and let an email replace it with one of its own:

```blade
<x-mj-head>
    <x-mj-preview>News from {{ config('app.name') }}</x-mj-preview>
    @yield('head')
</x-mj-head>
```

```blade
@section('head')
    <x-mj-preview>Your order is on its way.</x-mj-preview>
@endsection
```

An email without a preview, or with an empty one, gets nothing extra in its body.

## Differences from MJML

The preview is the one MJML 5.4 renders, apart from its whitespace. A component written inside is rendered, while MJML
leaves its tag as text.
