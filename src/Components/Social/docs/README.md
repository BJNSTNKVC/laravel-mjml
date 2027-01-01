# Social

The Social component links to social networks, to share a page or to follow someone, with an icon and a color for each.
The networks sit in a row or below each other in a list, with or without text, and the app serves the icons itself.

| Desktop                                                                               | Phone                                                                  |
|---------------------------------------------------------------------------------------|------------------------------------------------------------------------|
| ![Networks to share on, every icon and a list with text, desktop](images/desktop.png) | ![The same networks, with more rows of icons, phone](images/phone.png) |

## Usage

Put it in a [Column](../../Column/docs/README.md) component, with a `<mj-social-element>` for each network:

```blade
<mj-column>
    <mj-social font-size="15px" icon-size="30px">
        <mj-social-element href="https://example.com" name="facebook">Facebook</mj-social-element>
        <mj-social-element alt="GitHub" href="https://example.com" name="github" />
    </mj-social>
</mj-column>
```

It renders a small table for each network, along with the row the column gives them all. This is the first one, without
the markup for classic Outlook:

```html
<table
    align="center"
    border="0"
    cellpadding="0"
    cellspacing="0"
    role="presentation"
    style="float: none; display: inline-table;"
>
    <tbody>
        <tr>
            <td style="padding: 4px; vertical-align: middle;">
                <table
                    border="0"
                    cellpadding="0"
                    cellspacing="0"
                    role="presentation"
                    style="background: #3b5998; border-radius: 3px; width: 30px;"
                >
                    <tbody>
                        <tr>
                            <td style="font-size: 0; height: 30px; vertical-align: middle; width: 30px;">
                                <a
                                    href="https://www.facebook.com/sharer/sharer.php?u=https://example.com"
                                    target="_blank"
                                >
                                    <img
                                        alt=""
                                        src="https://your-app.com/vendor/mjml/social/facebook.png"
                                        style="border: 0; border-radius: 3px; display: block;"
                                        width="30"
                                    >
                                </a>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </td>
            <td style="vertical-align: middle; padding: 4px 4px 4px 0; text-align: left;">
                <a
                    href="https://www.facebook.com/sharer/sharer.php?u=https://example.com"
                    style="color: #333333; font-size: 15px; font-family: Ubuntu, Helvetica, Arial, sans-serif; line-height: 22px; text-decoration: none;"
                    target="_blank"
                >
                    Facebook
                </a>
            </td>
        </tr>
    </tbody>
</table>
```

## Attributes

| Attribute                    | Default                                | Description                                                                                     |
|------------------------------|----------------------------------------|-------------------------------------------------------------------------------------------------|
| `align`                      | `center`                               | Position of the networks in their column: `left`, `center` or `right`.                          |
| `border`                     | None                                   | Border around each icon, such as `1px solid #cccccc`.                                           |
| `border-radius`              | `3px`                                  | Rounding of the corners of the icons. Classic Outlook keeps them square.                        |
| `color`                      | `#333333`                              | Color of the text.                                                                              |
| `container-background-color` | None                                   | Color behind the cell the networks are in, padding included.                                    |
| `css-class`                  | None                                   | CSS classes to add to the cell the networks are in.                                             |
| `font-family`                | `Ubuntu, Helvetica, Arial, sans-serif` | Fonts of the text, the first one available being used.                                          |
| `font-size`                  | `13px`                                 | Size of the text, in pixels.                                                                    |
| `font-style`                 | None                                   | Style of the text, such as `italic`.                                                            |
| `font-weight`                | None                                   | Thickness of the text, such as `700`.                                                           |
| `icon-height`                | None                                   | Height of the color behind the icons, in pixels or percent. The same as `icon-size` by default. |
| `icon-padding`               | None                                   | Space around the icons, inside their color, in pixels or percent.                               |
| `icon-size`                  | `20px`                                 | Size of the icons, in pixels.                                                                   |
| `inner-padding`              | None                                   | Space around each icon, in pixels or percent. `4px` when not set.                               |
| `line-height`                | `22px`                                 | Space between the lines, in pixels, percent or as a multiple of the size.                       |
| `mode`                       | `horizontal`                           | `horizontal` for a row, `vertical` for a list.                                                  |
| `padding`                    | `10px 25px`                            | Space around the networks, in pixels or percent.                                                |
| `padding-bottom`             | None                                   | Space below the networks, in place of the one in `padding`.                                     |
| `padding-left`               | None                                   | Space left of the networks, in place of the one in `padding`.                                   |
| `padding-right`              | None                                   | Space right of the networks, in place of the one in `padding`.                                  |
| `padding-top`                | None                                   | Space above the networks, in place of the one in `padding`.                                     |
| `text-decoration`            | `none`                                 | Lines on the text, such as `underline`.                                                         |
| `text-padding`               | None                                   | Space around the text, in pixels or percent. `4px 4px 4px 0` when not set.                      |

Except for `align`, `container-background-color`, `css-class`, `mode` and the paddings around it, the component passes
these on to its networks. `inner-padding` becomes their `padding`. Each network can still set its own.

`<mj-social-element>` has these. The defaults apply when `<mj-social>` passes on nothing:

| Attribute          | Default                                | Description                                                               |
|--------------------|----------------------------------------|---------------------------------------------------------------------------|
| `align`            | `left`                                 | Alignment of the text: `left`, `center` or `right`.                       |
| `alt`              | None                                   | Text shown in place of the icon, and read out by screen readers.          |
| `background-color` | That of the network                    | Color behind the icon.                                                    |
| `border`           | `0`                                    | Border around the icon.                                                   |
| `border-radius`    | `3px`                                  | Rounding of the corners of the icon.                                      |
| `color`            | `#000000`                              | Color of the text.                                                        |
| `css-class`        | None                                   | CSS classes to add to the table row the network is in.                    |
| `font-family`      | `Ubuntu, Helvetica, Arial, sans-serif` | Fonts of the text, the first one available being used.                    |
| `font-size`        | `13px`                                 | Size of the text, in pixels.                                              |
| `font-style`       | None                                   | Style of the text, such as `italic`.                                      |
| `font-weight`      | None                                   | Thickness of the text, such as `700`.                                     |
| `href`             | None                                   | Address to share or open. See [Links](#links).                            |
| `icon-height`      | None                                   | Height of the color behind the icon, in pixels or percent.                |
| `icon-padding`     | None                                   | Space around the icon, inside its color, in pixels or percent.            |
| `icon-position`    | `left`                                 | Side of the text the icon is on: `left` or `right`.                       |
| `icon-size`        | None                                   | Size of the icon, in pixels.                                              |
| `line-height`      | `1`                                    | Space between the lines, in pixels, percent or as a multiple of the size. |
| `name`             | None                                   | Name of the [network](#networks).                                         |
| `padding`          | `4px`                                  | Space around the icon, in pixels or percent.                              |
| `padding-bottom`   | None                                   | Space below the icon, in place of the one in `padding`.                   |
| `padding-left`     | None                                   | Space left of the icon, in place of the one in `padding`.                 |
| `padding-right`    | None                                   | Space right of the icon, in place of the one in `padding`.                |
| `padding-top`      | None                                   | Space above the icon, in place of the one in `padding`.                   |
| `rel`              | None                                   | `rel` of the link, such as `noopener`.                                    |
| `sizes`            | None                                   | Widths of the icon by screen, to choose from the addresses in `srcset`.   |
| `src`              | That of the network                    | Address of the icon.                                                      |
| `srcset`           | None                                   | Addresses of the icon in other sizes.                                     |
| `target`           | `_blank`                               | Where the link opens.                                                     |
| `text-decoration`  | `none`                                 | Lines on the text, such as `underline`.                                   |
| `text-padding`     | `4px 4px 4px 0`                        | Space around the text, in pixels or percent.                              |
| `title`            | None                                   | Text shown when the pointer is over the icon.                             |
| `vertical-align`   | `middle`                               | Position of the icon next to a higher text: `top`, `middle` or `bottom`.  |

As in MJML, every other attribute is left out of the email.

Defaults for `<mj-social-element>` in an [Attributes](../../Attributes/docs/README.md) component win over what
`<mj-social>` passes on, while those of `<mj-all>` don't.

## Networks

These have an icon and a color of their own:

| Name         | Icon              | Color     | With an `href`     |
|--------------|-------------------|-----------|--------------------|
| `facebook`   | `facebook.png`    | `#3b5998` | Shares the address |
| `twitter`    | `twitter.png`     | `#55acee` | Shares the address |
| `x`          | `twitter-x.png`   | `#000000` | Shares the address |
| `google`     | `google-plus.png` | `#dc4e41` | Shares the address |
| `pinterest`  | `pinterest.png`   | `#bd081c` | Shares the address |
| `linkedin`   | `linkedin.png`    | `#0077b5` | Shares the address |
| `tumblr`     | `tumblr.png`      | `#344356` | Shares the address |
| `xing`       | `xing.png`        | `#296366` | Shares the address |
| `instagram`  | `instagram.png`   | `#3f729b` | Opens the address  |
| `web`        | `web.png`         | `#4BADE9` | Opens the address  |
| `snapchat`   | `snapchat.png`    | `#FFFA54` | Opens the address  |
| `youtube`    | `youtube.png`     | `#EB3323` | Opens the address  |
| `github`     | `github.png`      | `#000000` | Opens the address  |
| `vimeo`      | `vimeo.png`       | `#53B4E7` | Opens the address  |
| `medium`     | `medium.png`      | `#000000` | Opens the address  |
| `soundcloud` | `soundcloud.png`  | `#EF7F31` | Opens the address  |
| `dribbble`   | `dribbble.png`    | `#D95988` | Opens the address  |

Names are in lower case. For any other network, or a different icon, set the `src` and `background-color`:

```blade
<mj-social-element
    alt="Our forum"
    background-color="#1d3557"
    href="https://example.com/forum"
    src="{{ asset('images/forum.png') }}"
/>
```

The icons are white on a transparent background, so `background-color` changes the color of any of them.

## Icons

The package comes with an icon for every network in the table, as a PNG of 192 by 192 pixels and at most 2 KB. That is
enough for an `icon-size` of `64px` on phones with three pixels for each one in the email.

Emails load them from `vendor/mjml/social` in the public folder of the app. An app made with Laravel's own
`composer.json` publishes them there after each `composer require` and `composer update`. In any other app, publish them
with:

```bash
php artisan vendor:publish --tag=mjml-assets --force
```

Commit them along with the app, as `composer install` on a server doesn't publish them.

Icons that aren't published still work, as the package serves them at the same address through a route. That is slower,
and the web server has to pass requests for images it doesn't find on to Laravel.

Their address starts with the `ASSET_URL` of the app, or its `APP_URL`. Inboxes load them from there, so they stay
empty in emails sent from an address only your computer knows, such as `http://localhost`.

## Links

With an `href`, both the icon and the text are links. For a network that shares, the address goes in its share link, so
`href="https://example.com"` on `facebook` opens Facebook with that page ready to share. Add `-noshare` to the name to
open the address itself, such as that of a profile:

```blade
<mj-social-element href="https://example.com/profile" name="facebook-noshare">Follow us</mj-social-element>
```

As in MJML, the address goes in a share link as it is written. Encode one that has a `&`, `#` or `+` in it, or the
network only gets the part before it:

```blade
<mj-social-element :href="rawurlencode($article->url)" name="facebook">Share</mj-social-element>
```

Twitter redirects to X, and `twitter` and `x` only differ in their icon and color. Google+ has closed, so its share link
no longer works. Both are there because MJML has them.

Without an `href`, a network has no link, which makes a list of icons with a text.

## Contents

The text of a network can hold HTML, such as `<b>`, and Blade works there as anywhere else, so `{{ $name }}` is
escaped. Don't put a link in it when there is an `href`. A network without text only shows its icon, so describe it in
`alt`.

A row that doesn't fit the screen continues on the next line, except in classic Outlook. In a list, all icons and texts
line up, so give every network the same `icon-position` there.

Only networks go directly in the component, along with [Raw](../../Raw/docs/README.md) components. Other text and HTML
tags written there are left out, as they are by MJML.

## Fonts

A font named in `font-family` is loaded the same way as for a [Text](../../Text/docs/README.md#fonts) component.

## Email clients

MJML keeps a list of the [email clients that support `<mj-social>`](https://mjml.io/compatibility/mj-social) and each of
its attributes. It includes the apps of Gmail and Outlook, but not their mobile sites.

## Differences from MJML

The markup is the one MJML 5.4 renders, apart from its whitespace, with four exceptions:

- MJML loads the icons from Mailjet's server, and advises against relying on them. Here the app serves icons of its own,
  which look slightly different.
- MJML also drops the networks inside an HTML tag it doesn't know, such as a `<div>`. Here only the tag is left out, and
  the networks stay.
- An `icon-size` without a number gives the icon a width of `NaN` in MJML, and none here.
- A component inside a network or an HTML comment is rendered, while MJML leaves its tag as text.

## Credits

All icons but the one of `web` come from [Simple Icons](https://simpleicons.org), which releases them under CC0. The
logos remain trademarks of their owners, so follow the guidelines of each network when you use them.
