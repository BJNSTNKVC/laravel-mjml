# Title

The Title component names the email. Browsers and email clients show the name in the tab or window when the email is
opened on its own, and screen readers announce it. Without one, people see a blank or a file name.

## Usage

Put it in the [Head](../../Head/docs/README.md):

```blade
<x-mjml lang="en">
    <x-mj-head>
        <x-mj-title>Welcome, {{ $name }}</x-mj-title>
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
    </head>
    <body>
        <div aria-label="Welcome, John Doe" lang="en" dir="auto" role="article" aria-roledescription="email">
            <!-- Your content -->
        </div>
    </body>
</html>
```

Webmail clients remove the `<title>` tag, so the title is set once more as the `aria-label` of the content. That is the
one screen readers announce there. Readers don't see the title in the email itself.

## Attributes

It has none. As in MJML, every attribute is left out of the email.

## Contents

A title is plain text. Tags aren't left out but show up as they are written, so `<b>John</b>` reads as exactly that.

Laravel doesn't fill it with the subject of the email, which inboxes show in their list. Write the title in the view as
well, even when both say the same.

## More than one

The last `<x-mj-title>` in the head counts, even when it is empty. A layout can start with a title for every email, and
let an email replace it with one of its own:

```blade
<x-mj-head>
    <x-mj-title>{{ config('app.name') }}</x-mj-title>
    @yield('head')
</x-mj-head>
```

```blade
@section('head')
    <x-mj-title>Your order has shipped</x-mj-title>
@endsection
```

An email without a title, or with an empty one, gets an empty `<title>` and no `aria-label`.

## Differences from MJML

The title is the one MJML 5.4 renders, with one exception. Quotes, tags and other special characters are escaped here,
while MJML prints them as they are, so a quote in a title cuts its `aria-label` off there.
