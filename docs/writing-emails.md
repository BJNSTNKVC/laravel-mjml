# Writing Emails

The components are Blade components, so everything Blade offers works between them. Widths are worked out once the
whole email is known, so columns made in a loop, sections behind a condition and parts kept in files of their own lay
out exactly as if they were written by hand.

## Tags

The components go by the tags MJML gives them, so an email from its documentation or editor works in a view as it is.
With the `x-` of other Blade components in front they do exactly the same, and one email can use both:

```blade
<mj-text>Hello {{ $name }},</mj-text>
<x-mj-text>Lorem ipsum dolor sit amet.</x-mj-text>
```

These work in every view of the app. To show them as text on a page, with an example of MJML for instance, put them in
`@verbatim`. Those in Blade comments, in PHP and between `{{ }}` or `{!! !!}` are left alone too.

Whole MJML files are best [converted](converting-mjml.md), as Blade is stricter about how tags are written.

If another package in the app already renders MJML from views, it needs to find these tags as they were written. Turn
them off in `.env`, and only the ones with `x-` belong to this package:

```
MJML_TAGS=false
```

Views that were compiled before keep the old setting, so clear them after changing it:

```bash
php artisan view:clear
```

## Loops

Columns made in a loop share their section like written ones:

```blade
<mj-section>
    @foreach($products as $product)
        <mj-column>
            <mj-text>{{ $product->name }}</mj-text>
        </mj-column>
    @endforeach
</mj-section>
```

With three products, each column takes a third of the width, and with four, a quarter. `$loop` and `@each` work as
anywhere else.

## Conditions

A component behind a condition that isn't met is left out, and the ones around it share the width without it:

```blade
<mj-section>
    <mj-column>
        <mj-text>Total: {{ $order->total }}</mj-text>
    </mj-column>
    @if($order->discount)
        <mj-column>
            <mj-text>You saved {{ $order->discount }}</mj-text>
        </mj-column>
    @endif
</mj-section>
```

## Partials

Put the parts several emails share, such as a footer, in a view of their own:

```blade
{{-- resources/views/mail/partials/footer.blade.php --}}
<mj-section>
    <mj-column>
        <mj-text align="center" font-size="11px">123 Main Street</mj-text>
    </mj-column>
</mj-section>
```

Then include it wherever it belongs:

```blade
<mj-body>
    ...
    @include('mail.partials.footer')
</mj-body>
```

A part that has to stay an MJML, CSS or HTML file, as something else uses it too, can be loaded with
[`<mj-include>`](../src/Components/Include/docs/README.md) instead.

## Components of your own

Parts that take values work well as anonymous components. Pass the attributes left out of `@props` on to a component
with `{{ $attributes }}`, and give them defaults with `merge`:

```blade
{{-- resources/views/components/mail/product.blade.php --}}
@props(['product'])

<mj-column {{ $attributes->merge(['background-color' => '#f4f4f4']) }}>
    <mj-text>{{ $product->name }}</mj-text>
</mj-column>
```

```blade
<mj-section>
    @foreach($products as $product)
        <x-mail.product :product="$product" padding-left="10px" />
    @endforeach
</mj-section>
```

An attribute written on a component wins over one passed on to it, and both win over the defaults in
[`<mj-attributes>`](../src/Components/Attributes/docs/README.md).

As it does for every class component, Laravel also gives the components inside yours the attributes left out of
`@props`, even without `{{ $attributes }}`. A component that has one of them takes it, and the components inside that
one no longer receive it. Declare the attributes meant for your component alone in `@props`.

## Layouts

Every email starts with `<mjml>`, so what all of them share can go in a layout component:

```blade
{{-- resources/views/components/mail/layout.blade.php --}}
<mjml {{ $attributes->merge(['lang' => 'en']) }}>
    <mj-body>
        {{ $slot }}
        @include('mail.partials.footer')
    </mj-body>
</mjml>
```

```blade
<x-mail.layout>
    <mj-section>
        ...
    </mj-section>
</x-mail.layout>
```

A layout the email extends with `@extends`, and fills with `@section`, works the same way.

To give all emails the same colors, font and defaults without a layout, set them in a [theme](theming.md).

## Rendering

Components only render inside `<mjml>`, as their widths depend on the whole email, so a partial rendered on its own
gives placeholders instead. The package [reports](finding-mistakes.md) those when the email is sent. For the same reason, their output can't be cached or reused in another email: render the
components again for each one.
