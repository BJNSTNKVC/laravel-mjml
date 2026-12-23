# Writing Emails

The components are Blade components, so everything Blade offers works between them. Widths are worked out once the
whole email is known, so columns made in a loop, sections behind a condition and parts kept in files of their own lay
out exactly as if they were written by hand.

## Loops

Columns made in a loop share their section like written ones:

```blade
<x-mj-section>
    @foreach($products as $product)
        <x-mj-column>
            <x-mj-text>{{ $product->name }}</x-mj-text>
        </x-mj-column>
    @endforeach
</x-mj-section>
```

With three products, each column takes a third of the width, and with four, a quarter. `$loop` and `@each` work as
anywhere else.

## Conditions

A component behind a condition that isn't met is left out, and the ones around it share the width without it:

```blade
<x-mj-section>
    <x-mj-column>
        <x-mj-text>Total: {{ $order->total }}</x-mj-text>
    </x-mj-column>
    @if($order->discount)
        <x-mj-column>
            <x-mj-text>You saved {{ $order->discount }}</x-mj-text>
        </x-mj-column>
    @endif
</x-mj-section>
```

## Partials

Put the parts several emails share, such as a footer, in a view of their own:

```blade
{{-- resources/views/mail/partials/footer.blade.php --}}
<x-mj-section>
    <x-mj-column>
        <x-mj-text align="center" font-size="11px">123 Main Street</x-mj-text>
    </x-mj-column>
</x-mj-section>
```

Then include it wherever it belongs:

```blade
<x-mj-body>
    ...
    @include('mail.partials.footer')
</x-mj-body>
```

`@include` takes the place of MJML's `<mj-include>`.

## Components of your own

Parts that take values work well as anonymous components. Pass the attributes left out of `@props` on to a component
with `{{ $attributes }}`, and give them defaults with `merge`:

```blade
{{-- resources/views/components/mail/product.blade.php --}}
@props(['product'])

<x-mj-column {{ $attributes->merge(['background-color' => '#f4f4f4']) }}>
    <x-mj-text>{{ $product->name }}</x-mj-text>
</x-mj-column>
```

```blade
<x-mj-section>
    @foreach($products as $product)
        <x-mail.product :product="$product" padding-left="10px" />
    @endforeach
</x-mj-section>
```

An attribute written on a component wins over one passed on to it, and both win over the defaults in
[`<x-mj-attributes>`](../src/Components/Attributes/docs/README.md).

As it does for every class component, Laravel also gives the components inside yours the attributes left out of
`@props`, even without `{{ $attributes }}`. A component that has one of them takes it, and the components inside that
one no longer receive it. Declare the attributes meant for your component alone in `@props`.

## Layouts

Every email starts with `<x-mjml>`, so what all of them share can go in a layout component:

```blade
{{-- resources/views/components/mail/layout.blade.php --}}
<x-mjml {{ $attributes->merge(['lang' => 'en']) }}>
    <x-mj-body>
        {{ $slot }}
        @include('mail.partials.footer')
    </x-mj-body>
</x-mjml>
```

```blade
<x-mail.layout>
    <x-mj-section>
        ...
    </x-mj-section>
</x-mail.layout>
```

A layout the email extends with `@extends`, and fills with `@section`, works the same way.

## Rendering

Components only render inside `<x-mjml>`, as their widths depend on the whole email, so a partial rendered on its own
gives placeholders instead. The package [reports](finding-mistakes.md) those when the email is sent. For the same reason, their output can't be cached or reused in another email: render the
components again for each one.
