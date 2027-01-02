---
name: mjml-development
description: Write, change, convert, send and test Laravel emails made with the bjnstnkvc/mjml Blade components, such as mj-section, mj-column, mj-text and mj-button, including their attributes, themes, loops, partials, layouts and templates.
---

# MJML Development

## When to use this skill

Use this skill when writing or changing the view of a Mailable or notification in an app that requires
`bjnstnkvc/mjml`, when an email looks wrong, or when moving `.mjml` files into the app.

## How it works

- Every MJML tag is a Blade component, and an email is a Blade view. It renders in PHP when it is sent, with no Node,
  npm package, API or build step. The components work right after `composer require bjnstnkvc/mjml`.
- Tags, attributes and defaults are those of MJML 5.4, so its documentation applies to them. Only [themes](#theming) and
  the `:data` of `<mj-include>` are additions.
- `<mj-text>` and `<x-mj-text>` are the same component. Follow the style the app already uses. With `MJML_TAGS=false`,
  only the tags with `x-` work.
- A component that MJML doesn't have, such as `<mj-chart>`, is an error unless the app has one with that name.

## Writing an email

Start from a ready-made one when it fits. List the templates, then copy one to `resources/views/mail/welcome.blade.php`,
with its placeholder images in `public/images/mail/welcome`:

```bash
php artisan mjml:template
```

```bash
php artisan mjml:template basic welcome
```

The templates are in `vendor/bjnstnkvc/mjml/src/Templates/<Name>/resources/views`, to read as examples of whole emails.
They take their colors and font from the theme, so leave each `var(--theme-<name>)` in a copy as it is.

Without one, write the view yourself:

```blade
{{-- resources/views/mail/order.blade.php --}}
<mjml lang="en">
    <mj-head>
        <mj-title>Order {{ $order->number }}</mj-title>
        <mj-preview>Your order is on its way.</mj-preview>
        <mj-attributes>
            <mj-all font-family="var(--theme-font)" />
            <mj-text color="var(--theme-text)" font-size="16px" line-height="1.5" />
            <mj-button background-color="var(--theme-accent)" />
            <mj-class name="heading" color="var(--theme-primary)" font-size="24px" font-weight="700" />
        </mj-attributes>
    </mj-head>
    <mj-body background-color="#f4f4f4">
        <mj-section background-color="#ffffff">
            <mj-column>
                <mj-text mj-class="heading">Hello {{ $order->customer }},</mj-text>
                @if($order->note)
                    <mj-text>{{ $order->note }}</mj-text>
                @endif
                <mj-button href="{{ $url }}">Track order</mj-button>
            </mj-column>
        </mj-section>
        @foreach($order->products as $product)
            <mj-section background-color="#ffffff">
                <mj-column width="30%">
                    <mj-image alt="" src="{{ $product->image }}" />
                </mj-column>
                <mj-column vertical-align="middle" width="70%">
                    <mj-text>{{ $product->name }}</mj-text>
                </mj-column>
            </mj-section>
        @endforeach
    </mj-body>
</mjml>
```

Then name it as the `view` of a Mailable. Never use `markdown`, as Laravel then adds the styles of its own theme:

```php
public function content(): Content
{
    return new Content(
        view: 'mail.order',
        with: ['order' => $this->order, 'url' => route('orders.show', $this->order)],
    );
}
```

A notification passes it to its message: `(new MailMessage)->subject('Your order')->view('mail.order', $data)`.

The components only make the HTML version. For a plain text one, write a view of its own and pass it as `text`.

## Theming

A theme in `config/mjml.php` holds the look of the app's emails. Read it before choosing a color or font, and publish it
with `php artisan vendor:publish --tag=mjml-config` when the app doesn't have the file. The `default` theme starts with:

| Value     | For                                                       | Default                        |
|-----------|-----------------------------------------------------------|--------------------------------|
| `primary` | Titles, and the background of headers and other sections. | `#1e3a5f`                      |
| `accent`  | Buttons, and links and lines that stand out.              | `#c2410c`                      |
| `text`    | Longer texts.                                             | `#525252`                      |
| `font`    | Font of all components.                                   | `Helvetica, Arial, sans-serif` |

Write a value as `var(--theme-<name>)` in an attribute, in `<mj-style>` or in the `style` of HTML. It looks like a CSS
variable, but the package puts the value itself in the email, so it works in every client. Never use `config()` for it,
as that ignores the theme of the email. A theme can have more values, under any name.

The values change nothing by themselves. To give every email the same defaults, add them to the `attributes` of the
theme, by tag, for `mj-all`, or for the classes in `mj-class`:

```php
'themes' => [
    'default' => [
        'primary' => '#14532d',
        'accent' => '#b45309',
        'muted' => '#a1a1aa',

        'attributes' => [
            'mj-all' => ['font-family' => 'var(--theme-font)'],
            'mj-button' => ['background-color' => 'var(--theme-accent)'],
            'mj-class' => [
                'heading' => ['color' => 'var(--theme-primary)', 'font-size' => '24px'],
            ],
        ],
    ],

    'winter' => [
        'primary' => '#0c4a6e',
    ],
],
```

- Leave out of an email what the theme already sets. Its own `<mj-attributes>` win over the theme, and its `<mj-all>`
  even over what the theme sets for a tag.
- A theme takes what it leaves out from `default`. `MJML_THEME` picks the one of the app, and `theme` on `<mjml>` that
  of one email: `<mjml lang="en" theme="winter">` or `:theme="$order->brand"`.
- Changing a theme changes every email that uses it. For a color only one email has, write it in that email.
- White text has to be readable on `primary` and `accent`, as the templates put it there.

## Where components go

- `<mjml>` holds `<mj-head>` and `<mj-body>`, once each.
- `<mj-body>` holds `<mj-section>`, `<mj-wrapper>` and `<mj-hero>`.
- `<mj-wrapper>` holds `<mj-section>` and `<mj-hero>`.
- `<mj-section>` holds `<mj-column>` and `<mj-group>`.
- `<mj-group>` holds `<mj-column>`.
- `<mj-column>` holds `<mj-text>`, `<mj-button>`, `<mj-image>`, `<mj-table>`, `<mj-spacer>`, `<mj-divider>`,
  `<mj-social>`, `<mj-navbar>`, `<mj-accordion>` and `<mj-carousel>`.
- `<mj-hero>` holds the same as a column: `<mj-text>`, `<mj-button>`, `<mj-image>`, `<mj-table>`, `<mj-spacer>`,
  `<mj-divider>`, `<mj-social>`, `<mj-navbar>`, `<mj-accordion>` and `<mj-carousel>`.
- `<mj-head>` holds `<mj-title>`, `<mj-preview>`, `<mj-attributes>`, `<mj-font>`, `<mj-breakpoint>`, `<mj-style>` and
  `<mj-html-attributes>`.

All of them take `<mj-raw>` too, and `<mj-include>` goes where the contents of its file belong. For more rows, add
sections, as neither sections nor columns go in a column.

Text and HTML directly in one of these never reaches readers, so put it in `<mj-text>`. The other way around,
components can't go in `<mj-text>`, `<mj-button>` or `<mj-table>`, which take HTML.

## Blade in an email

- Blade runs first, so columns made in a loop share the width of their section, and one behind an `@if` that isn't met
  leaves its share to the others.
- Directives go between components, never in `<mj-raw>`, as other template languages need in MJML, and never inside a
  tag. Bind the attribute instead, where `null` keeps the default: `:color="$paid ? '#2d6a4f' : null"`.
- `{{ $name }}` is escaped everywhere. Print HTML you trust with `{!! $html !!}`, and the line breaks of a text someone
  typed with `{!! nl2br(e($text)) !!}`.
- Write `@{{ name }}` for a placeholder the service that sends the email fills in, and `@@context` in JSON-LD.
- Use `{{-- --}}` to switch a component off, as one in an HTML comment still renders. HTML comments reach readers.
- To show MJML tags as text on a page, put them in `@verbatim`.
- Close tags without contents with `/>`, write them in lowercase, and leave no spaces around `=`. A bare `alt` becomes
  "true", so write `alt=""`.

Parts that emails share are Blade views, which know the variables of the email:

```blade
@include('mail.partials.footer')
```

Such a partial holds whole sections when it is included in the body, or whole columns in a section. What every email
shares can go in a layout component, and parts with values in anonymous components:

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
{{-- resources/views/components/mail/product.blade.php --}}
@props(['product'])

<mj-column {{ $attributes->merge(['background-color' => '#f4f4f4']) }}>
    <mj-text>{{ $product->name }}</mj-text>
</mj-column>
```

Components only render inside `<mjml>`, so never render or cache a partial on its own.

## Phones

Columns stack on phones by themselves. The mobile sites of Gmail and Outlook ignore all CSS in the head though, media
queries and the styles of components included, so never rely on it alone. Add the rules an email needs to its
`<mj-head>`, where `inline` puts them on the elements themselves:

```blade
<mj-style inline="inline">
    a { color: var(--theme-accent); text-decoration: underline; }
    .mj-full-width-mobile { width: 100% !important; }
    .mj-carousel-image img { width: 100% !important; }
</mj-style>
```

- The first is for links in texts, as Gmail leaves out the underline browsers give them. Buttons, menus and social links
  keep their own look.
- The second is for images with `fluid-on-mobile`, which stay small there otherwise. It counts on wide screens too, so
  only use it when they fill their column there. To leave others out, give the ones that do a `css-class` and write
  `.wide .mj-full-width-mobile`.
- The third is for carousels, which are wider than the screen in Gmail otherwise. The image files have to be at least as
  wide as the carousel, as the images never get wider than their file.
- Lines between the rows of a table need a border on each `<th>` or `<td>`, as one on a `<tr>` doesn't show there.
- Carousels only show their first image there, without arrows. Give them `thumbnails="supported"`, as a tap on a
  thumbnail closes the email in Gmail otherwise. Accordions show every text, and navbars all links.

The templates have the rules they need, so keep those in a copy.

## Attributes

- Every component in the body but `<mj-raw>` takes `css-class`, and every component in it takes `mj-class`. They aren't
  repeated in the lists below.
- `padding-*` stands for `padding-top`, `padding-right`, `padding-bottom` and `padding-left`, and the same goes for
  `border-*`, `inner-border-*`, `inner-padding-*` and `ico-padding-*`. One side counts over the attribute for all.
- A value after `=` is the default. The others have none.
- Write sizes with their unit, such as `padding="10px 25px"`. A `width` takes pixels or percentages, except for the
  email and images, which take pixels only.
- There is no `class`, `style`, `margin` or `id` on components, apart from the `id` of the body. Style with attributes,
  or give a `css-class` rules in `<mj-style>`.
- An attribute the component doesn't have is left out of the email and reported as a mistake.

For what a single attribute does, read the constructor of its component in
`vendor/bjnstnkvc/mjml/src/Components/<Name>/View/Components`.

### `<mjml>`

The email itself. Always set `lang`, such as `lang="en"` or `:lang="app()->getLocale()"`, as screen readers use it.
`dir` takes `ltr`, `rtl` or `auto`, and `owa="desktop"` shows the desktop version in older Outlook.com inboxes. `theme`
names the [theme](#theming) of the email.

Attributes: `owa`, `lang="und"`, `dir="auto"`, `theme`.

### `<mj-body>`

Everything readers see. `width` is that of the email, in pixels only. `background-color` fills the whole screen.

Attributes: `background-color`, `id`, `width="600px"`.

## Layout

### `<mj-section>`

A row of the email. Its columns share the width evenly, and stack on screens below 480px.

Attributes: `background-color`, `background-position="top center"`, `background-position-x`, `background-position-y`,
`background-repeat="repeat"`, `background-size="auto"`, `background-url`, `border`, `border-*`, `border-radius`,
`direction="ltr"`, `full-width`, `gutter`, `padding="20px 0"`, `padding-*`, `text-align="center"`.

- `gutter` is the space between its columns. `direction="rtl"` turns their order around, but not on phones, where they
  stack as written.
- `full-width="full-width"` stretches the background across the screen. The value has to be written out.
- For an image behind the columns, set `background-url` with `background-size="cover"`,
  `background-repeat="no-repeat"` and a `background-color` for readers who have images turned off.

### `<mj-wrapper>`

One background or border behind several sections. `gap` is the space between them. Never set a `background-url` on both
a wrapper and a section in it, as classic Outlook doesn't support that.

Attributes: `background-color`, `background-position="top center"`, `background-position-x`, `background-position-y`,
`background-repeat="repeat"`, `background-size="auto"`, `background-url`, `border`, `border-*`, `border-radius`,
`direction="ltr"`, `full-width`, `gap`, `padding="20px 0"`, `padding-*`, `text-align="center"`.

### `<mj-column>`

Attributes: `background-color`, `border`, `border-*`, `border-radius`, `direction="ltr"`, `inner-background-color`,
`inner-border`, `inner-border-*`, `inner-border-radius`, `padding`, `padding-*`, `vertical-align="top"`, `width`.

- Leave `width` out for equal columns. Otherwise write a percentage of the section, such as `33.3333%` for 200 of 600
  pixels, and keep the sum at 100% or less. It takes pixels too, but those don't shrink along when Gmail has less room
  than the window on desktop, so columns get cut off or end up below each other.
- The `inner-` attributes style the content inside the padding, so they need a `padding`.

### `<mj-group>`

Keeps the columns in it side by side on phones too. Use it for a few narrow columns, with widths in percent, which are
a part of the group. Write the `width` of the group itself in percent as well.

Attributes: `background-color`, `direction="ltr"`, `vertical-align`, `width`.

### `<mj-hero>`

An image behind content components, without columns.

Attributes: `background-color="#ffffff"`, `background-height`, `background-position="center center"`, `background-url`,
`background-width`, `border-radius`, `height="0px"`, `inner-background-color`, `inner-padding`, `inner-padding-*`,
`mode="fixed-height"`, `padding="0px"`, `padding-*`, `vertical-align="top"`.

- By default, `height` sets the height, padding included, such as `height="400px"`.
- With `mode="fluid-height"`, it keeps the proportions of the image instead, and needs both `background-width` and
  `background-height`, in pixels. Classic Outlook needs these two as well.

## Content

### `<mj-text>`

Text and any HTML, such as `<p>`, `<h1>`, `<a>` and lists. `line-height="1"` is tight, so set about `1.5` for
paragraphs. Style tags in it with `style`, and give links a color and an [underline](#phones).

Attributes: `align="left"`, `color="#000000"`, `container-background-color`,
`font-family="Ubuntu, Helvetica, Arial, sans-serif"`, `font-size="13px"`, `font-style`, `font-weight`, `height`,
`letter-spacing`, `line-height="1"`, `padding="10px 25px"`, `padding-*`, `text-decoration`, `text-transform`.

### `<mj-button>`

A link that looks like a button. The slot is its label, without a link in it. Make it larger with `inner-padding` rather
than `height`, and keep a `width` in pixels at `280px` or less, so it fits phones.

Attributes: `align="center"`, `background-color="#414141"`, `border="none"`, `border-*`, `border-radius="3px"`,
`color="#ffffff"`, `container-background-color`, `font-family="Ubuntu, Helvetica, Arial, sans-serif"`,
`font-size="13px"`, `font-style`, `font-weight="normal"`, `height`, `href`, `inner-padding="10px 25px"`,
`letter-spacing`, `line-height="120%"`, `name`, `padding="10px 25px"`, `padding-*`, `rel`, `target="_blank"`,
`text-align`, `text-decoration="none"`, `text-transform="none"`, `title`, `vertical-align="middle"`, `width`.

### `<mj-image>`

Attributes: `align="center"`, `alt=""`, `border="0"`, `border-*`, `border-radius`, `container-background-color`,
`fluid-on-mobile`, `font-size="13px"`, `height="auto"`, `href`, `max-height`, `name`, `padding="10px 25px"`,
`padding-*`, `rel`, `sizes`, `src`, `srcset`, `target="_blank"`, `title`, `usemap`, `width`.

- `width` is in pixels only, and an image never gets wider than its column. `padding="0"` lets it touch the edges.
- Use a file twice as wide as it shows, with an address inboxes can reach, so not `localhost`. To send the image along
  instead, use `src="{{ $message->embed(public_path('images/logo.png')) }}"`.
- `fluid-on-mobile="true"` makes it as wide as its column on phones, but needs [another rule](#phones) for the mobile
  sites of Gmail and Outlook.
- Describe the image in `alt`, or where its link goes, and leave `alt` out for decoration.

### `<mj-table>`

Rows of data. Write `<tr>`, `<th>` and `<td>` in it, without a `<table>` tag, and use `@foreach` for the rows. Set
`align` and `style` on the cells, as `align` on the component moves the whole table. Borders go on the cells too, as
those on a `<tr>` [don't always show](#phones). Keep it to a few short columns, as cells don't stack on phones. For
things side by side, use columns.

Attributes: `align="left"`, `border="none"`, `cellpadding="0"`, `cellspacing="0"`, `color="#000000"`,
`container-background-color`, `font-family="Ubuntu, Helvetica, Arial, sans-serif"`, `font-size="13px"`,
`line-height="22px"`, `padding="10px 25px"`, `padding-*`, `role`, `table-layout="auto"`, `width="100%"`.

```blade
<mj-table>
    <tr>
        <th align="left" scope="col" style="border-bottom: 1px solid #dddddd;">Product</th>
        <th align="right" scope="col" style="border-bottom: 1px solid #dddddd;">Price</th>
    </tr>
    @foreach($order->products as $product)
        <tr>
            <td>{{ $product->name }}</td>
            <td align="right" style="white-space: nowrap;">{{ $product->price }}</td>
        </tr>
    @endforeach
</mj-table>
```

### `<mj-spacer>`

Vertical space, in pixels. Prefer the `padding` of the components around it for small distances.

Attributes: `container-background-color`, `height="20px"`, `padding`, `padding-*`.

### `<mj-divider>`

A line. `width` takes pixels or a percentage.

Attributes: `align="center"`, `border-color="#000000"`, `border-style="solid"`, `border-width="4px"`,
`container-background-color`, `padding="10px 25px"`, `padding-*`, `width="100%"`.

### `<mj-social>`

Links to social networks, with an icon for each `<mj-social-element>` in it. `mode="vertical"` makes a list.

Attributes: `align="center"`, `border`, `border-radius="3px"`, `color="#333333"`, `container-background-color`,
`font-family="Ubuntu, Helvetica, Arial, sans-serif"`, `font-size="13px"`, `font-style`, `font-weight`, `icon-height`,
`icon-padding`, `icon-size="20px"`, `inner-padding`, `line-height="22px"`, `mode="horizontal"`, `padding="10px 25px"`,
`padding-*`, `text-decoration="none"`, `text-padding`.

### `<mj-social-element>`

The slot is an optional text next to the icon. Without one, describe the icon in `alt`.

Attributes: `align="left"`, `alt=""`, `background-color`, `border="0"`, `border-radius="3px"`, `color="#000000"`,
`font-family="Ubuntu, Helvetica, Arial, sans-serif"`, `font-size="13px"`, `font-style`, `font-weight`, `href`,
`icon-height`, `icon-padding`, `icon-position="left"`, `icon-size`, `line-height="1"`, `name`, `padding="4px"`,
`padding-*`, `rel`, `sizes`, `src`, `srcset`, `target="_blank"`, `text-decoration="none"`,
`text-padding="4px 4px 4px 0"`, `title`, `vertical-align="middle"`.

- `name` takes `facebook`, `twitter`, `x`, `google`, `pinterest`, `linkedin`, `tumblr`, `xing`, `instagram`, `web`,
  `snapchat`, `youtube`, `github`, `vimeo`, `medium`, `soundcloud` or `dribbble`. For others, set `src` and
  `background-color`.
- The first eight share the `href`. To open it instead, such as a profile, add `-noshare`: `name="facebook-noshare"`.

```blade
<mj-social icon-size="30px">
    <mj-social-element href="https://example.com/profile" name="facebook-noshare">Follow us</mj-social-element>
    <mj-social-element alt="GitHub" href="https://example.com" name="github" />
</mj-social>
```

### `<mj-navbar>`

A row of `<mj-navbar-link>` links. `hamburger="hamburger"` folds them behind an icon on phones, which only works in
Apple Mail. `base-url` goes in front of every `href`, so leave it out when links are full addresses.

Attributes: `align="center"`, `base-url`, `hamburger`, `ico-align="center"`, `ico-close="⊗"`, `ico-color="#000000"`,
`ico-font-family="Ubuntu, Helvetica, Arial, sans-serif"`, `ico-font-size="30px"`, `ico-line-height="30px"`,
`ico-open="☰"`, `ico-padding="10px"`, `ico-padding-*`, `ico-text-decoration="none"`, `ico-text-transform="uppercase"`,
`padding`, `padding-*`.

### `<mj-navbar-link>`

Attributes: `color="#000000"`, `font-family="Ubuntu, Helvetica, Arial, sans-serif"`, `font-size="13px"`, `font-style`,
`font-weight="normal"`, `href`, `letter-spacing`, `line-height="22px"`, `name`, `padding="15px 10px"`, `padding-*`,
`rel`, `target="_blank"`, `text-decoration="none"`, `text-transform="uppercase"`.

### `<mj-accordion>`

Titles that open a text with a tap. It holds one `<mj-accordion-element>` for each, and passes its `border`,
`font-family` and `icon-` attributes on to them. Clients that can't fold it show every text.

Attributes: `border="2px solid black"`, `container-background-color`,
`font-family="Ubuntu, Helvetica, Arial, sans-serif"`, `icon-align="middle"`, `icon-height="32px"`,
`icon-position="right"`, `icon-unwrapped-alt="-"`, `icon-unwrapped-url`, `icon-width="32px"`, `icon-wrapped-alt="+"`,
`icon-wrapped-url`, `padding="10px 25px"`, `padding-*`.

### `<mj-accordion-element>`

Holds one `<mj-accordion-title>`, then one `<mj-accordion-text>`.

Attributes: `background-color`, `border`, `font-family`, `icon-align`, `icon-height`, `icon-position`,
`icon-unwrapped-alt`, `icon-unwrapped-url`, `icon-width`, `icon-wrapped-alt`, `icon-wrapped-url`.

### `<mj-accordion-title>`

Attributes: `background-color`, `color`, `font-family`, `font-size="13px"`, `font-weight`, `padding="16px"`,
`padding-*`.

### `<mj-accordion-text>`

Attributes: `background-color`, `color`, `font-family`, `font-size="13px"`, `font-weight`, `letter-spacing`,
`line-height="1"`, `padding="16px"`, `padding-*`.

```blade
<mj-accordion>
    <mj-accordion-element>
        <mj-accordion-title>When does it arrive?</mj-accordion-title>
        <mj-accordion-text>Lorem ipsum dolor sit amet.</mj-accordion-text>
    </mj-accordion-element>
</mj-accordion>
```

### `<mj-carousel>`

Images to flip through, one `<mj-carousel-image>` each, all of the same size. Many clients only show the first one, so
put the most important one there. Add [the rule](#phones) that makes it fit phones in Gmail. Set `thumbnails` to
`supported`, which shows them only where they can select an image, or to `hidden`. With `visible`, a tap on one closes
the email on the mobile site of Gmail.

Attributes: `align="center"`, `border-radius="6px"`, `container-background-color`, `icon-width="44px"`, `left-icon`,
`padding`, `padding-*`, `right-icon`, `tb-border="2px solid transparent"`, `tb-border-radius="6px"`,
`tb-hover-border-color="#fead0d"`, `tb-selected-border-color="#cccccc"`, `tb-width`, `thumbnails="visible"`.

### `<mj-carousel-image>`

Attributes: `alt=""`, `border-radius`, `href`, `rel`, `src`, `target="_blank"`, `tb-border`, `tb-border-radius`,
`thumbnails-src`, `title`.

### `<mj-raw>`

HTML that goes in the email as it is, for what other components don't cover. In a column or hero, start it with `<tr>`
and `<td>`. `position="file-start"` puts it before the document, directly in `<mjml>`.

Attributes: `position`.

### `<mj-include>`

Loads an MJML, CSS or HTML file, for parts that other tools use too. For everything else, use `@include`.

Attributes: `path`, `type`, `css-inline`, `data`.

- `path` starts at the folder of the view. `type` takes `mjml`, `css` or `html`, and `css-inline="inline"` puts the CSS
  on the elements.
- `:data` fills in placeholders such as `{{ company }}` in the file. Blade doesn't run in it.

```blade
<mj-include path="./partials/footer.mjml" :data="['company' => $company]" />
```

## Head

### `<mj-head>`

Holds what applies to the whole email. Only the first one counts. It has no attributes.

### `<mj-title>`

Names the document in browser tabs and for screen readers, as plain text. It doesn't set the subject.

### `<mj-preview>`

Plain text that inboxes show next to the subject. Never hide a preheader in the body yourself.

### `<mj-attributes>`

Defaults for other components of this email. Those for every email go in the [theme](#theming). An attribute on a
component counts over a class, a class over the tag, and the tag over `<mj-all>`. Tags in it take the attributes of that
component.

### `<mj-all>`

Defaults for every component, sections and columns included. Use it for a `font-family`, never for a `padding`.

### `<mj-class>`

Defaults for components with its `name` in their `mj-class`, along with any attribute to set.

Attributes: `name`.

### `<mj-font>`

Loads a web font once a `font-family` in the body uses it. `href` is the address of its stylesheet. End the
`font-family` with common fonts, as Gmail and others don't load web fonts. Open Sans, Droid Sans, Lato, Roboto and
Ubuntu need no `<mj-font>`.

Attributes: `name`, `href`.

### `<mj-breakpoint>`

The screen width below which columns stack, `480px` by default.

Attributes: `width`.

### `<mj-style>`

CSS for the head, such as `:hover` and media queries. With `inline="inline"`, it goes on the elements it matches
instead, for clients that ignore the head, such as the [mobile sites](#phones) of Gmail and Outlook. Attributes count
over CSS, so end rules with `!important`. For a text, match the `<div>` in it: `.intro div { ... }` for
`css-class="intro"`.

Attributes: `inline`.

### `<mj-html-attributes>`

Adds HTML attributes to elements of the finished email. It holds `<mj-selector>` components.

### `<mj-selector>`

Attributes: `path`.

### `<mj-html-attribute>`

Attributes: `name`.

```blade
<mj-html-attributes>
    <mj-selector path=".greeting div">
        <mj-html-attribute name="data-id">42</mj-html-attribute>
    </mj-selector>
</mj-html-attributes>
```

## Converting MJML files

Never rewrite `.mjml` files by hand. The command takes files and folders, and writes them to `resources/views/mail`:

```bash
php artisan mjml:convert emails
```

Read its output: it lists the variables each email needs, and the line of everything to fix. Variables such as
`{{ name }}` become `{{ $name }}`, while loops and conditions of other template languages stay as text to replace with
Blade. `--force` overwrites emails that exist, edits included, so only use it when asked to.

## Checking an email

- Mistakes don't stop an email. They are logged as a warning with the view and line, or thrown with
  `MJML_VALIDATION=strict`. Set that in `phpunit.xml`: `<env name="MJML_VALIDATION" value="strict"/>`.
- Values aren't checked, so `width="wide"` isn't reported. A theme, or a value of one, that doesn't exist is.
- Test with Laravel's own assertions, such as `(new OrderMail($order))->assertSeeInHtml('Track order')`.
- Return the Mailable from a route to see the email in a browser.
- Gmail cuts off emails over 102 KB, so limit long lists and link to the rest.
- `config/mjml.php` has the `tags`, `validation`, `theme`, `themes`, `fonts` and `breakpoint` of every email. Run
  `php artisan view:clear` after changing `tags`.

## Common mistakes

- Installing Node, `mjml` or another MJML package to render the emails.
- Extending or calling the package's classes, which can change in any version. Write components of the app as Blade
  views. Only `InvalidMarkup` and the `Problem` objects in its `$problems` stay the same until version 2.
- Text or HTML directly in a section or column, or `<mj-text>` directly in a section.
- `class`, `style` or Tailwind on a component, which does nothing.
- Brand colors and fonts written out in an email, instead of `var(--theme-<name>)`.
- `<mj-image src="logo.png">` without the `/` at its end, which is a syntax error in Blade.
- `<mj-raw>` around `@if` or `@foreach`.
- A `<div>` around sections or columns. Use `<mj-wrapper>` or the attributes of the section.
- A `width` in percent on an `<mj-image>`, which is read as pixels.
- Styles for phones only in the head, or a border on a `<tr>`, which the mobile sites of Gmail and Outlook don't show.
- Relative addresses, `localhost` and SVG images, which don't show in inboxes.
- `<x-mail::message>` and other components of Laravel's Markdown emails in the same view.
