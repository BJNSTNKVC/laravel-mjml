# Navbar

The Navbar component puts a menu in an email, with its links in a row. On phones it can fold them behind a menu icon in
the clients that allow it, and every other client keeps showing the links.

| Desktop                                                       | Phone                                                   | Phone, opened                                     |
|---------------------------------------------------------------|---------------------------------------------------------|---------------------------------------------------|
| ![A menu above and below a text, desktop](images/desktop.png) | ![The same menus, one behind an icon](images/phone.png) | ![The links of the menu, opened](images/open.png) |

## Usage

Put it in a [Column](../../Column/docs/README.md) component, with a `<mj-navbar-link>` for each link:

```blade
<mj-column>
    <mj-navbar base-url="https://example.com">
        <mj-navbar-link href="/shop">Shop</mj-navbar-link>
        <mj-navbar-link href="/contact">Contact</mj-navbar-link>
    </mj-navbar>
</mj-column>
```

It renders, along with the row the column gives it and a table for classic Outlook:

```html
<div class="mj-inline-links">
    <a
        class="mj-link"
        href="https://example.com/shop"
        style="display: inline-block; color: #000000; font-family: Ubuntu, Helvetica, Arial, sans-serif; font-size: 13px; font-weight: normal; line-height: 22px; text-decoration: none; text-transform: uppercase; padding: 15px 10px;"
        target="_blank"
    >
        Shop
    </a>
    <!-- The other links -->
</div>
```

## Attributes

| Attribute             | Default                                | Description                                                                         |
|-----------------------|----------------------------------------|-------------------------------------------------------------------------------------|
| `align`               | `center`                               | Position of the links in their column: `left`, `center` or `right`.                 |
| `base-url`            | None                                   | Address put in front of every `href`. See [Links](#links).                          |
| `css-class`           | None                                   | CSS classes to add to the cell the links are in.                                    |
| `hamburger`           | None                                   | `hamburger` folds the links behind an icon on phones. See [Phones](#phones).        |
| `ico-align`           | `center`                               | Position of the icon: `left`, `center` or `right`.                                  |
| `ico-close`           | `⊗`                                    | Character or text that closes the links.                                            |
| `ico-color`           | `#000000`                              | Color of the icon.                                                                  |
| `ico-font-family`     | `Ubuntu, Helvetica, Arial, sans-serif` | Fonts of the icon, the first one available being used.                              |
| `ico-font-size`       | `30px`                                 | Size of the icon, in pixels or percent.                                             |
| `ico-line-height`     | `30px`                                 | Height of the line the icon is on, in pixels, percent or as a multiple of its size. |
| `ico-open`            | `☰`                                    | Character or text that opens the links.                                             |
| `ico-padding`         | `10px`                                 | Space around the icon, in pixels or percent.                                        |
| `ico-padding-bottom`  | None                                   | Space below the icon, in place of the one in `ico-padding`.                         |
| `ico-padding-left`    | None                                   | Space left of the icon, in place of the one in `ico-padding`.                       |
| `ico-padding-right`   | None                                   | Space right of the icon, in place of the one in `ico-padding`.                      |
| `ico-padding-top`     | None                                   | Space above the icon, in place of the one in `ico-padding`.                         |
| `ico-text-decoration` | `none`                                 | Lines on the icon, such as `underline`.                                             |
| `ico-text-transform`  | `uppercase`                            | Capitalization of a text used as the icon, such as `none`.                          |
| `padding`             | None                                   | Space around the links, in pixels or percent.                                       |
| `padding-bottom`      | None                                   | Space below the links, in place of the one in `padding`.                            |
| `padding-left`        | None                                   | Space left of the links, in place of the one in `padding`.                          |
| `padding-right`       | None                                   | Space right of the links, in place of the one in `padding`.                         |
| `padding-top`         | None                                   | Space above the links, in place of the one in `padding`.                            |

Those that start with `ico-` do nothing without `hamburger`.

`<mj-navbar-link>` has these:

| Attribute         | Default                                | Description                                                               |
|-------------------|----------------------------------------|---------------------------------------------------------------------------|
| `color`           | `#000000`                              | Color of the text.                                                        |
| `css-class`       | None                                   | CSS classes to add to the link.                                           |
| `font-family`     | `Ubuntu, Helvetica, Arial, sans-serif` | Fonts of the text, the first one available being used.                    |
| `font-size`       | `13px`                                 | Size of the text, in pixels.                                              |
| `font-style`      | None                                   | Style of the text, such as `italic`.                                      |
| `font-weight`     | `normal`                               | Thickness of the text, such as `700`.                                     |
| `href`            | None                                   | Address the link opens.                                                   |
| `letter-spacing`  | None                                   | Space between the letters, in pixels or `em`. It can be negative.         |
| `line-height`     | `22px`                                 | Space between the lines, in pixels, percent or as a multiple of the size. |
| `name`            | None                                   | `name` of the link.                                                       |
| `padding`         | `15px 10px`                            | Space around the text, in pixels or percent.                              |
| `padding-bottom`  | None                                   | Space below the text, in place of the one in `padding`.                   |
| `padding-left`    | None                                   | Space left of the text, in place of the one in `padding`.                 |
| `padding-right`   | None                                   | Space right of the text, in place of the one in `padding`.                |
| `padding-top`     | None                                   | Space above the text, in place of the one in `padding`.                   |
| `rel`             | None                                   | `rel` of the link, such as `noopener`.                                    |
| `target`          | `_blank`                               | Where the link opens.                                                     |
| `text-decoration` | `none`                                 | Lines on the text, such as `underline`.                                   |
| `text-transform`  | `uppercase`                            | Capitalization of the text, such as `none` or `capitalize`.               |

As in MJML, every other attribute is left out of the email.

To give all links the same style, set defaults for `<mj-navbar-link>` in an
[Attributes](../../Attributes/docs/README.md) component.

## Links

The `base-url` goes in front of each `href` as it is written, so `https://example.com` and `/shop` become
`https://example.com/shop`. That includes an `href` that already is a whole address, which then no longer works. Leave
`base-url` out when some links go to another site, or when the app makes the addresses:

```blade
<mj-navbar>
    <mj-navbar-link href="{{ route('shop') }}">Shop</mj-navbar-link>
    <mj-navbar-link href="https://example.org">Forum</mj-navbar-link>
</mj-navbar>
```

A link without an `href` shows its text and opens nothing.

## Phones

Links that don't fit the screen continue on the next line. With `hamburger="hamburger"`, or just `hamburger`, screens
below the [breakpoint](../../Breakpoint/docs/README.md) show an icon instead, and a tap on it opens the links below each
other:

```blade
<mj-navbar
    base-url="https://example.com"
    hamburger="hamburger"
    ico-color="#ffffff"
>
    <mj-navbar-link color="#ffffff" href="/shop">Shop</mj-navbar-link>
    <mj-navbar-link color="#ffffff" href="/contact">Contact</mj-navbar-link>
</mj-navbar>
```

According to MJML, this only works in Apple Mail, such as on iPhones. Other clients keep the links in a row, without an
icon, so keep the menu short enough to look good on a phone either way.

The icon is a character of the font, so it looks a little different on each device. `ico-open` and `ico-close` take any
other character or a text, such as `ico-open="Menu"`. The menu opens with a tap or a click, but not with the keyboard,
so don't put a link in it that readers can't do without.

## Contents

The text of a link can hold HTML, such as `<b>` or a small image, and Blade works there as anywhere else, so
`{{ $name }}` is escaped. Don't put a link in it, as it is one already.

Only links go directly in the component, along with [Raw](../../Raw/docs/README.md) components. Other text and HTML tags
written there are left out, as they are by MJML. Outside of a navbar, a link has no table around it in classic Outlook,
so use a [Text](../../Text/docs/README.md) or [Button](../../Button/docs/README.md) component there.

## Fonts

A font named in `font-family` or `ico-font-family` is loaded the same way as for a
[Text](../../Text/docs/README.md#fonts) component.

## Email clients

MJML keeps a list of the [email clients that support `<mj-navbar>`](https://mjml.io/compatibility/mj-navbar) and each of
its attributes. It includes the apps of Gmail and Outlook, but not their mobile sites.

## Differences from MJML

The markup is the one MJML 5.4 renders, apart from its whitespace, with these exceptions:

- MJML also drops the links inside an HTML tag it doesn't know, such as a `<div>`. Here only the tag is left out, and
  the links stay.
- MJML only folds the links with `hamburger="hamburger"`. Here `hamburger` without a value and `:hamburger="true"` do so
  too.
- HTML in `ico-open` and `ico-close` is shown as text, while MJML renders it.
- With a `base-url`, a link without an `href` opens an address that ends in `undefined` in MJML, and nothing here.
- MJML reports `container-background-color` on a navbar as unknown but uses it all the same, for example when it comes
  from `<mj-all>`. Here it isn't reported.
- A component inside a link or an HTML comment is rendered, while MJML leaves its tag as text.
