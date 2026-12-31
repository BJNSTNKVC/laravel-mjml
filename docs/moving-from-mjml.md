# Moving From MJML

The tags, their attributes and their defaults are those of MJML 5.4, so what you know about them still counts. What
changes is everything around them: data, loops and conditions are Blade's, and the email renders in PHP when it is
sent, with no build step before it.

To move files you already have, start with [`mjml:convert`](converting-mjml.md), which also converts the loops and
conditions of [Handlebars, Jinja, Nunjucks and Twig](converting-mjml.md#template-languages). This guide explains what it
leaves for you to do, and how to write new emails.

## The same email in both

An order with a loop, a condition and a shared footer. MJML has neither loops nor data, so its version has placeholders
for another template language, here Handlebars:

```html
<!-- emails/order.mjml -->
<mjml lang="en">
  <mj-head>
    <mj-title>Order {{ order.number }}</mj-title>
    <mj-attributes>
      <mj-text font-size="16px" line-height="24px" />
    </mj-attributes>
  </mj-head>
  <mj-body>
    <mj-section>
      <mj-column>
        <!-- <mj-image src="logo.png" /> -->
        <mj-text>Hello {{ name }},</mj-text>
        <mj-raw>{{#if order.note}}</mj-raw>
        <mj-text>{{ order.note }}</mj-text>
        <mj-raw>{{/if}}</mj-raw>
      </mj-column>
    </mj-section>
    <mj-raw>{{#each order.products}}</mj-raw>
    <mj-section>
      <mj-column width="30%">
        <mj-image alt="" src="{{ image }}" />
      </mj-column>
      <mj-column width="70%">
        <mj-text>{{ name }}</mj-text>
      </mj-column>
    </mj-section>
    <mj-raw>{{/each}}</mj-raw>
    <mj-include path="./partials/footer.mjml" />
  </mj-body>
</mjml>
```

```blade
{{-- resources/views/mail/order.blade.php --}}
<mjml lang="en">
    <mj-head>
        <mj-title>Order {{ $order->number }}</mj-title>
        <mj-attributes>
            <mj-text font-size="16px" line-height="24px" />
        </mj-attributes>
    </mj-head>
    <mj-body>
        <mj-section>
            <mj-column>
                {{-- <mj-image src="logo.png" /> --}}
                <mj-text>Hello {{ $name }},</mj-text>
                @if($order->note)
                    <mj-text>{{ $order->note }}</mj-text>
                @endif
            </mj-column>
        </mj-section>
        @foreach($order->products as $product)
            <mj-section>
                <mj-column width="30%">
                    <mj-image alt="" src="{{ $product->image }}" />
                </mj-column>
                <mj-column width="70%">
                    <mj-text>{{ $product->name }}</mj-text>
                </mj-column>
            </mj-section>
        @endforeach
        <mj-include path="./partials/footer.mjml" :data="['company' => $company]" />
    </mj-body>
</mjml>
```

The footer is the same file in both, here in a `partials` folder next to the email. `:data` fills in the
`{{ company }}` in it. It could also become a [Blade view](#partials).

## What becomes what

| With MJML                              | With Blade                                                                 |
|----------------------------------------|----------------------------------------------------------------------------|
| `mjml order.mjml -o order.html`        | Nothing. A [mailable](sending-emails.md) renders the view when it sends.   |
| `{{ order.number }}`                   | `{{ $order->number }}`, or `{{ $order['number'] }}` for an array           |
| `{{{ intro }}}`                        | `{!! $intro !!}`                                                           |
| `<mj-raw>{{#each products}}</mj-raw>`  | `@foreach($products as $product)`                                          |
| `<mj-raw>{{#if note}}</mj-raw>`        | `@if($note)`                                                               |
| `<mj-include path="./footer.mjml" />`  | The same, with `:data` for its placeholders, or an [`@include`](#partials) |
| `<!-- <mj-image src="logo.png" /> -->` | `{{-- <mj-image src="logo.png" /> --}}`                                    |
| A component registered in JavaScript   | A [Blade component](writing-emails.md#components-of-your-own)              |

## Loops and conditions

Write directives right between the components. Other template languages need an `<mj-raw>` around them in MJML, but in
Blade that breaks the email.

MJML works out widths before the data is there, so a column in a loop counts as a single one, however many it becomes.
Blade runs first, so here three products give three columns that share the width. Remove any `width` you only set to
make up for that.

A directive can't go inside a tag either. Bind the attribute instead, and `null` leaves it at its default:

```blade
<mj-section :background-color="$order->paid ? '#e6f4ea' : null">
    ...
</mj-section>
```

## Partials

A part that emails share can stay an MJML file or become a Blade view. Take this footer:

```html
<!-- partials/footer.mjml -->
<mj-section>
  <mj-column>
    <mj-text>Sent by {{ company }}</mj-text>
  </mj-column>
</mj-section>
```

### As an MJML file

The file stays as it is, so other tools can keep using it. Load it with
[`<mj-include>`](../src/Components/Include/docs/README.md), as in MJML, and pass what it needs in `:data`:

```blade
<mj-include path="./partials/footer.mjml" :data="['company' => $company]" />
```

`mjml:convert` writes the tag for you, `:data` included. A file without placeholders needs none. A name that isn't in
`:data` stays in the email as `{{ company }}`, so the service that sends the email can fill it in.

### As a Blade view

A view can have loops and conditions in it. Move the footer to one, and write its placeholders as variables:

```blade
{{-- resources/views/mail/partials/footer.blade.php --}}
<mj-section>
    <mj-column>
        <mj-text>Sent by {{ $company }}</mj-text>
        @foreach($links as $link)
            <mj-text><a href="{{ $link->url }}">{{ $link->name }}</a></mj-text>
        @endforeach
    </mj-column>
</mj-section>
```

Then include it. It knows the variables of the email already, so only pass those that differ:

```blade
@include('mail.partials.footer')
@include('mail.partials.footer', ['company' => 'Example Inc.'])
```

### Which one to use

|                      | `<mj-include>`                      | `@include`                                 |
|----------------------|-------------------------------------|--------------------------------------------|
| Best for             | Files that something else uses too  | Everything else                            |
| Variables            | Only those in `:data`               | All of the email, and those you pass       |
| Loops and conditions | Reach readers as text               | Work                                       |
| Components           | Those of MJML, and class components | All, anonymous ones too                    |
| `<mj-head>` in it    | Is added to the head of the email   | Is not, so give the head a partial as well |

Such a partial for the head goes inside the one of the email:

```blade
<mj-head>
    @include('mail.partials.head')
    <mj-title>Order {{ $order->number }}</mj-title>
</mj-head>
```

When emails share more than parts, a [layout](writing-emails.md#layouts) can hold all of it.

## Escaping

MJML lets everything through and leaves escaping to the template language. In Blade:

- `{{ $name }}` is escaped, in text, in attributes and in the title.
- `{{{ $name }}}` is escaped too, unlike in Handlebars. Only `{!! $name !!}` prints HTML, so use it for HTML you trust.
  In a file loaded with `<mj-include>`, both print HTML.
- Line breaks in a text someone typed need `{!! nl2br(e($note)) !!}`.
- `@{{ name }}` reaches the email as `{{ name }}`, for the service that sends it to fill in.
- A word that is also a directive, such as `@if`, runs. Write `@@if` to show it. Addresses such as `john@example.com`
  are fine, and so are `@media` and `@import` in CSS.
- `"@context"` in the JSON-LD of an `<mj-raw>` is one of those words, so write `"@@context"` there.
- PHP tags run, which includes `<?xml` on some servers.

## Stricter tags

Blade reads some tags differently, mostly ones that MJML forgives:

| Written                             | In MJML               | In Blade                                       |
|-------------------------------------|-----------------------|------------------------------------------------|
| `<mj-image src="logo.png">`         | Drops what follows    | Syntax error. End it with `/>`.                |
| `<mj-text color = "red">`           | Works                 | Syntax error. Leave out the spaces around `=`. |
| `<MJ-TEXT>`                         | Loses its text        | Left out and reported. Use lowercase.          |
| `<mj-image src="logo.png" alt />`   | An empty `alt`        | An `alt` of "true". Write `alt=""`.            |
| `<mj-text color="red" color="tan">` | The first one counts  | The last one counts.                           |
| `<mj-text :color="red">`            | Reported as unknown   | The value runs as PHP.                         |
| `<mj-chart />`                      | Left out and reported | Error, unless the app has such a component.    |
| `<x-alert />`                       | Left out and reported | The app's own component, or an error.          |
| A comment outside of `<mjml>`       | Left out              | Printed around the email. Use a Blade comment. |

`mjml:convert` takes care of these and of the words with an `@`, and lists the components the app doesn't have. So they
only matter in emails you write or paste yourself.

## Options

MJML takes options on the command line, in `.mjmlconfig` or in JavaScript. Here most of them have no use:

| Option in MJML                      | Here                                                                          |
|-------------------------------------|-------------------------------------------------------------------------------|
| `validationLevel`                   | `MJML_VALIDATION`, with the [same levels](finding-mistakes.md#strictness).    |
| `fonts`                             | `fonts` in `config/mjml.php`.                                                 |
| `minify`, `beautify`                | None. Spaces readers never see are [always left out](sending-emails.md#size). |
| `keepComments`                      | None. HTML comments always stay, and Blade comments never reach the email.    |
| `ignoreIncludes`, `includePath`     | None. Files always load, from any folder.                                     |
| `packages`, `presets`               | Components of the app.                                                        |
| `preprocessors`, `sanitizeStyles`   | None. Blade has already filled in the data.                                   |
| `skeleton`, `printerSupport`        | Not supported.                                                                |
| `juiceOptions`, `juicePreserveTags` | Not supported.                                                                |

MJML has no option for the breakpoint of every email. Here the configuration
[has one](../src/Components/Breakpoint/docs/README.md#for-every-email). Defaults for every email go in a
[theme](theming.md), which takes the place of a head file each email includes.

## Every difference

Apart from whitespace, a valid email gives the same HTML in both, except for the icons and in the cases below.

### In all components

- A component inside a text, a button, a table or an HTML comment is rendered. MJML leaves its tag as text.
- Around components, an HTML tag such as `<div>` is left out and what is in it stays. MJML drops that too.
- A size that isn't a number, such as `width="big"`, leaves out the HTML attribute or style where MJML writes `NaN`.
- Values aren't checked, only names. MJML also reports a `width` with a unit it doesn't know.
- The attributes of `<mjml>` are checked, unlike in MJML.
- Attributes MJML accepts but never uses are reported: `background-color` and `vertical-align` on a text,
  `font-weight` and `vertical-align` on a table, borders on a spacer, `text-padding` on a section or wrapper, and
  `gutter` on a wrapper.
- Attributes MJML uses but reports as unknown aren't reported: `align` on a section, column, group, hero or accordion,
  `width` on a hero, `border` and those that start with `icon-` on the title of an accordion, `tb-width` on an image of
  a carousel, and `container-background-color` on a navbar.
- An email without an `<mj-body>` comes out empty and is reported, or fails when validation is `strict`. In MJML it
  always fails.

### By component

- [Accordion](../src/Components/Accordion/docs/README.md): the app serves the icons, which are gray instead of white. A
  `font-family` for its titles or texts in `<mj-attributes>` works.
- [Body](../src/Components/Body/docs/README.md): a `width` in percent is read as pixels.
- [Breakpoint](../src/Components/Breakpoint/docs/README.md): a `width` without a unit is in pixels, and one in another
  unit is ignored. MJML prints both, which can break the layout.
- [Carousel](../src/Components/Carousel/docs/README.md): the app serves the arrows. Comments and `<mj-raw>` in it are
  left out, where MJML fails. `thumbnails` on a single image is reported and does nothing. An `icon-width` or color
  that could end the styles in the head is left out of them.
- [Divider](../src/Components/Divider/docs/README.md): lengths for classic Outlook have no rounding errors.
- [Font](../src/Components/Font/docs/README.md): a font without an `href` isn't loaded, and special characters in an
  `href` are encoded.
- [Group](../src/Components/Group/docs/README.md): a `padding` from `<mj-all>` doesn't make its columns narrower.
- [HTML Attributes](../src/Components/HtmlAttributes/docs/README.md): the rest of the HTML stays as you wrote it,
  selectors match tags in any case, and those of jQuery, such as `:first`, match nothing. Mistakes in a selector do
  nothing, where MJML fails. HTML in a value is kept.
- [Image](../src/Components/Image/docs/README.md): `fluid-on-mobile` works without a value. `full-width` does nothing,
  while MJML reports it but uses it all the same.
- [Include](../src/Components/Include/docs/README.md): `:data` fills in placeholders, which MJML leaves as they are. A
  missing file is an error instead of a comment. A file whose `<mjml>` has attributes works, and so does one with just
  an `<mj-head>` next to the head of the email.
- [MJML](../src/Components/Mjml/docs/README.md): has a `theme` attribute, for the [theme](theming.md) of the email.
- [Navbar](../src/Components/Navbar/docs/README.md): `hamburger` works without a value. HTML in `ico-open` and
  `ico-close` shows as text. With a `base-url`, a link without an `href` leads nowhere instead of to an address that
  ends in `undefined`.
- [Raw](../src/Components/Raw/docs/README.md): `position` can be set in `<mj-attributes>`, and
  `<!-- htmlmin:ignore -->` does nothing.
- [Section](../src/Components/Section/docs/README.md): a `gutter` in a unit other than pixels or percent is read as
  pixels, and by MJML as percent.
- [Social](../src/Components/Social/docs/README.md): the app serves the icons, which look slightly different.
- [Spacer](../src/Components/Spacer/docs/README.md): an `align` from `<mj-all>` isn't printed, which nobody can see.
- [Style](../src/Components/Style/docs/README.md): `inline` works without a value, and with `true`. Selectors
  with a comma in brackets work, repeated classes add up, those of jQuery match nothing, and `/* juice ignore */`
  comments do nothing.
- [Title](../src/Components/Title/docs/README.md): special characters are escaped, so quotes are safe.

The pages of the components have the details, along with a few things MJML does differently from its own documentation.
