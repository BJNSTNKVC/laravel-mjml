# Hero

The Hero component shows a large image with text and buttons on top of it, in classic Outlook too. Its height is either
fixed or follows the image.

| Desktop                                                                | Phone                                                              |
|------------------------------------------------------------------------|--------------------------------------------------------------------|
| ![A title, text and a button on an image, desktop](images/desktop.png) | ![A title, text and a button on an image, phone](images/phone.png) |

## Usage

Put it in the [Body](../../Body/docs/README.md) component, with the content directly in it. A hero needs no section or
column:

```blade
<mj-body>
    <mj-hero
        background-color="#1d3557"
        background-height="400px"
        background-url="https://example.com/mountains.png"
        background-width="600px"
        height="400px"
        padding="40px 20px"
        vertical-align="middle"
    >
        <mj-text align="center" color="#ffffff" font-size="32px">Hello John Doe!</mj-text>
        <mj-text align="center" color="#ffffff" line-height="1.5">Lorem ipsum dolor sit amet...</mj-text>
        <mj-button background-color="#e63946" href="https://example.com">Read more</mj-button>
    </mj-hero>
</mj-body>
```

Without its markup for classic Outlook, the hero renders:

```html
<div style="margin: 0 auto; max-width: 600px;">
    <table
        border="0"
        cellpadding="0"
        cellspacing="0"
        role="presentation"
        style="width: 100%;"
    >
        <tbody>
            <tr style="vertical-align: top;">
                <td
                    background="https://example.com/mountains.png"
                    style="
                        background: #1d3557 url('https://example.com/mountains.png') no-repeat center center / cover;
                        background-position: center center;
                        background-repeat: no-repeat;
                        padding: 40px 20px;
                        vertical-align: middle;
                        height: 320px;
                    "
                    height="320"
                >
                    <div class="mj-hero-content" style="margin: 0px auto;">
                        <!-- Your content, in two tables -->
                    </div>
                </td>
            </tr>
        </tbody>
    </table>
</div>
```

## Attributes

| Attribute                | Default         | Description                                                                                    |
|--------------------------|-----------------|------------------------------------------------------------------------------------------------|
| `background-color`       | `#ffffff`       | Color behind the content, also shown until the image loads.                                    |
| `background-height`      | None            | Height of the image, in pixels. Needed for classic Outlook and a fluid height.                 |
| `background-position`    | `center center` | Position of the image: `left`, `center` or `right` with `top`, `center` or `bottom`, or sizes. |
| `background-url`         | None            | Address of the image behind the content.                                                       |
| `background-width`       | None            | Width of the image, in pixels. Needed for a fluid height.                                      |
| `border-radius`          | None            | Roundness of the corners. Classic Outlook keeps them square.                                   |
| `css-class`              | None            | CSS classes to add to the outermost tag of the hero.                                           |
| `height`                 | `0px`           | Height of the hero with its padding, in pixels. Only used with a fixed height.                 |
| `inner-background-color` | None            | Color right behind the content, on top of the image.                                           |
| `inner-padding`          | None            | Space between the content and the edge of that color, in pixels or percent.                    |
| `inner-padding-bottom`   | None            | Space below the content, in place of the one in `inner-padding`.                               |
| `inner-padding-left`     | None            | Space left of the content, in place of the one in `inner-padding`.                             |
| `inner-padding-right`    | None            | Space right of the content, in place of the one in `inner-padding`.                            |
| `inner-padding-top`      | None            | Space above the content, in place of the one in `inner-padding`.                               |
| `mode`                   | `fixed-height`  | `fluid-height` lets the height follow the image.                                               |
| `padding`                | `0px`           | Space around the content and its color, in pixels or percent.                                  |
| `padding-bottom`         | None            | Space at the bottom of the hero, in place of the one in `padding`.                             |
| `padding-left`           | None            | Space at the left of the hero, in place of the one in `padding`.                               |
| `padding-right`          | None            | Space at the right of the hero, in place of the one in `padding`.                              |
| `padding-top`            | None            | Space at the top of the hero, in place of the one in `padding`.                                |
| `vertical-align`         | `top`           | Place of the content when the hero is higher: `top`, `middle` or `bottom`.                     |

As in MJML, every other attribute is left out of the email.

## Height

With a fixed height, the hero is as high as its `height` on every screen. The top and bottom padding are part of it, so
`height="400px"` with `padding="40px 20px"` leaves 320 pixels for the content.

With `mode="fluid-height"`, the hero keeps the proportions of its image instead and gets lower on phones. They come from
`background-width` and `background-height`, so without both of them the hero is only as high as its content:

```blade
<mj-hero
    background-height="400px"
    background-url="https://example.com/mountains.png"
    background-width="600px"
    mode="fluid-height"
>
    ...
</mj-hero>
```

Either way, a hero grows when its content doesn't fit. MJML's documentation gives `fluid-height` as the default, but
its code uses a fixed height, and so does this package.

## Width

A hero is as wide as the email, or as the inside of its [wrapper](../../Wrapper/docs/README.md), and narrower screens
use it all. Its left and right padding are taken from that width, so an [image](../../Image/docs/README.md) in it fits.

The inner padding isn't, as in MJML. In classic Outlook, an image without a `width` is then as wide as if there was no
inner padding, so give it a `width` that leaves room for it.

## Background image

The image always covers the whole hero, and what doesn't fit is cut off. Set a `background-color` along with it, since
many people have images turned off, and pick one the text stays readable on.

Classic Outlook gets an image of its own, at the top of the hero and in the size of `background-width` and
`background-height`. It isn't cut off and ignores `background-position`. Use an image as wide as the email and at least
as high as the hero, so it looks the same there.

## Contents

Content components go directly in a hero, each in a table row of its own. Sections, columns and other heroes can't go in
a hero. Text and HTML tags written there are left out, as they are by MJML. Wrap them in a
[Raw](../../Raw/docs/README.md) component to keep them.

HTML comments stay in the email. A component inside one still takes effect, so use a Blade comment (`{{-- --}}`) to
switch it off.

## Email clients

MJML keeps a list of the [email clients that support `<mj-hero>`](https://mjml.io/compatibility/mj-hero) and each of its
attributes. It includes the apps of Gmail and Outlook, but not their mobile sites.

## Differences from MJML

The markup is the one MJML 5.4 renders, apart from its whitespace, with four exceptions:

- MJML also drops the components inside an HTML tag it doesn't know, such as a `<div>`. Here only the tag is left out,
  and the components stay.
- A component inside an HTML comment is rendered, while MJML leaves its tag as text.
- With a fluid height, MJML sets the space next to the content to `NaN%` or `Infinity%` when a size of the image is
  missing or zero. Here that style is left out, which looks the same. A `height` without a number does the same for the
  height of the cell.
- MJML reports `align` and `width` on a hero as unknown but uses them all the same, for example when they come from
  `<mj-all>`. Here they work without being reported.
