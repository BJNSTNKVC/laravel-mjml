# Image

The Image component shows an image that fits its column, keeps its size in classic Outlook and can fill the screen on
phones.

| Desktop                                                                          | Phone                                                                                 |
|----------------------------------------------------------------------------------|---------------------------------------------------------------------------------------|
| ![A wide image above two smaller ones side by side, desktop](images/desktop.png) | ![The same images stacked, one of them wider than the other, phone](images/phone.png) |

## Usage

Put it in a [Column](../../Column/docs/README.md) component, with the full address of the image in `src`:

```blade
<mj-column>
    <mj-image
        alt="Mountains at sunrise"
        href="https://example.com/trips"
        src="https://example.com/images/mountains.jpg"
        width="300px"
    />
</mj-column>
```

It renders, along with the row the column gives it:

```html
<tr>
    <td align="center" style="font-size: 0px; padding: 10px 25px; word-break: break-word;">
        <table
            border="0"
            cellpadding="0"
            cellspacing="0"
            role="presentation"
            style="border-collapse: collapse; border-spacing: 0px;"
        >
            <tbody>
                <tr>
                    <td style="width: 300px;">
                        <a href="https://example.com/trips" target="_blank">
                            <img
                                alt="Mountains at sunrise"
                                height="auto"
                                src="https://example.com/images/mountains.jpg"
                                style="border: 0; display: block; outline: none; text-decoration: none; height: auto; width: 100%; font-size: 13px;"
                                width="300"
                            >
                        </a>
                    </td>
                </tr>
            </tbody>
        </table>
    </td>
</tr>
```

To send the image along with the email instead of linking to it, see
[Images](../../../../docs/sending-emails.md#images).

## Attributes

| Attribute                    | Default     | Description                                                                            |
|------------------------------|-------------|----------------------------------------------------------------------------------------|
| `align`                      | `center`    | Position of an image narrower than its column: `left`, `center` or `right`.            |
| `alt`                        | Empty       | Text for screen readers, also shown while the image isn't loaded.                      |
| `border`                     | `0`         | Border around the image, such as `1px solid #cccccc`.                                  |
| `border-bottom`              | None        | Border below the image, in place of the one in `border`.                               |
| `border-left`                | None        | Border left of the image, in place of the one in `border`.                             |
| `border-radius`              | None        | Rounding of the corners. Classic Outlook keeps them square.                            |
| `border-right`               | None        | Border right of the image, in place of the one in `border`.                            |
| `border-top`                 | None        | Border above the image, in place of the one in `border`.                               |
| `container-background-color` | None        | Color behind the cell the image is in, padding included.                               |
| `css-class`                  | None        | CSS classes to add to the cell the image is in.                                        |
| `fluid-on-mobile`            | None        | Set to `true` to make the image as wide as its column on phones, whatever its `width`. |
| `font-size`                  | `13px`      | Size of the `alt` text while the image isn't loaded, in pixels.                        |
| `height`                     | `auto`      | Height of the image, in pixels. `auto` keeps its proportions.                          |
| `href`                       | None        | Address the image links to.                                                            |
| `max-height`                 | None        | Largest height of the image, in pixels or percent. Classic Outlook ignores it.         |
| `name`                       | None        | `name` of the link.                                                                    |
| `padding`                    | `10px 25px` | Space around the image, in pixels or percent.                                          |
| `padding-bottom`             | None        | Space below the image, in place of the one in `padding`.                               |
| `padding-left`               | None        | Space left of the image, in place of the one in `padding`.                             |
| `padding-right`              | None        | Space right of the image, in place of the one in `padding`.                            |
| `padding-top`                | None        | Space above the image, in place of the one in `padding`.                               |
| `rel`                        | None        | `rel` of the link, such as `noopener`.                                                 |
| `sizes`                      | None        | Widths the image is shown at, for picking one from `srcset`.                           |
| `src`                        | None        | Address of the image.                                                                  |
| `srcset`                     | None        | Addresses of the image in other sizes. Clients that don't support it use `src`.        |
| `target`                     | `_blank`    | Where the link opens.                                                                  |
| `title`                      | None        | Text shown when the pointer is over the image, also added to the link.                 |
| `usemap`                     | None        | Name of an image map, such as `#map`. Not every email client supports them.            |
| `width`                      | None        | Width of the image, in pixels. As wide as its column allows by default.                |

As in MJML, every other attribute is left out of the email. `name`, `rel` and `target` only do something along with an
`href`.

## Width

Without a `width`, the image takes up what the left and right padding leave of the column. For one that touches both
edges of the column, set `padding="0"`.

A `width` larger than that is reduced to fit, so an image never makes its column wider. It is always read in pixels, as
in MJML: `50%` gives an image of 50 pixels.

Classic Outlook gets the width as an attribute, in whole pixels, so it shows the image at that size even when the file
is larger. For sharp images on high-density screens, use a file twice as wide as the image is shown.

## Phones

An image wider than the screen shrinks to fit it. A narrower one keeps its width, even without a `width` of its own, so
one that filled half of the email doesn't grow when its column takes up the whole screen. Set `fluid-on-mobile` to make
it as wide as the column there:

```blade
<mj-image
    alt="A red bicycle"
    fluid-on-mobile="true"
    src="https://example.com/images/bicycle.jpg"
    width="200px"
/>
```

That applies below the width set with the [Breakpoint](../../Breakpoint/docs/README.md) component, `480px` by default.
Leave `height` at `auto` for these, as the image would otherwise be stretched.

The mobile sites of Gmail and Outlook [ignore the styles](../../Style/docs/README.md#phones) this works with, so the
image keeps its width there. When it already fills its column on wider screens, write the same style on its elements:

```blade
<mj-style inline="inline">
    .mj-full-width-mobile { width: 100% !important; }
</mj-style>
```

This applies to every image with `fluid-on-mobile`, on wider screens too. One that is narrower than its column, as in
the example above, would fill it there as well. To leave those out, give the others a `css-class` and put it in front of
the selector, as in `.wide .mj-full-width-mobile`.

## Alternative text

Many email clients hide images until the reader allows them, so say in `alt` what the image shows. For an image with a
link, say where the link goes, as screen readers have nothing else to read.

An image that is only decoration needs no `alt`, as it is empty by default, which makes screen readers skip it. Don't
write `alt` without a value: Blade turns that into the text `true`.

## Email clients

MJML keeps a list of the [email clients that support `<mj-image>`](https://mjml.io/compatibility/mj-image) and each of
its attributes. It includes the apps of Gmail and Outlook, but not their mobile sites.

## Differences from MJML

The markup is the one MJML 5.4 renders, apart from its whitespace. Anything written inside an image is left out in
both.

- `fluid-on-mobile` also works without a value, and bound to a boolean with `:fluid-on-mobile`.
- A `height` that isn't a number adds no `height` attribute, where MJML writes `height="NaN"`.
- MJML reports `full-width` as unknown but uses it all the same. Here it is reported and does nothing.
