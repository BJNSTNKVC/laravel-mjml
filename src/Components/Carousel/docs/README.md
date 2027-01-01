# Carousel

The Carousel component shows several images in the place of one. Readers go through them with arrows or thumbnails, and
clients that can't do that show the first one.

| Desktop                                                                                    | Phone                                       |
|--------------------------------------------------------------------------------------------|---------------------------------------------|
| ![Three photos with thumbnails, and two on a dark background, desktop](images/desktop.png) | ![The same photos, phone](images/phone.png) |

## Usage

Put it in a [Column](../../Column/docs/README.md) component, with a `<mj-carousel-image>` for each image:

```blade
<mj-column>
    <mj-carousel>
        <mj-carousel-image alt="A red bag" src="https://example.com/red.jpg" />
        <mj-carousel-image alt="A blue bag" src="https://example.com/blue.jpg" />
    </mj-carousel>
</mj-column>
```

It renders this, along with the row the column gives it and styles in the head, shortened to its structure. The
characters in each name are random, so that several carousels in an email work on their own:

```html
<!--[if !mso]><!-->
<div class="mj-carousel">
    <input
        checked="checked"
        class="mj-carousel-radio mj-carousel-4f1c0e9ab27d3586-radio mj-carousel-4f1c0e9ab27d3586-radio-1"
        id="mj-carousel-4f1c0e9ab27d3586-radio-1"
        name="mj-carousel-radio-4f1c0e9ab27d3586"
        style="display: none; mso-hide: all;"
        type="radio"
    >
    <!-- The radio buttons of the other images -->
    <div class="mj-carousel-content mj-carousel-4f1c0e9ab27d3586-content">
        <!-- The thumbnails, and a table with the arrows and the images -->
    </div>
</div>
<!--<![endif]-->
<!--[if mso]>
    <!-- The first image -->
<![endif]-->
```

## Attributes

| Attribute                    | Default                 | Description                                                        |
|------------------------------|-------------------------|--------------------------------------------------------------------|
| `align`                      | `center`                | `align` of the cell the carousel is in, which it fills either way. |
| `border-radius`              | `6px`                   | Rounding of the corners of the images.                             |
| `container-background-color` | None                    | Color behind the cell the carousel is in, padding included.        |
| `css-class`                  | None                    | CSS classes to add to the cell the carousel is in.                 |
| `icon-width`                 | `44px`                  | Width of the arrows, in pixels or percent.                         |
| `left-icon`                  | A gray arrow            | Address of the arrow to the previous image. See [Arrows](#arrows). |
| `padding`                    | None                    | Space around the carousel, in pixels or percent.                   |
| `padding-bottom`             | None                    | Space below the carousel, in place of the one in `padding`.        |
| `padding-left`               | None                    | Space left of the carousel, in place of the one in `padding`.      |
| `padding-right`              | None                    | Space right of the carousel, in place of the one in `padding`.     |
| `padding-top`                | None                    | Space above the carousel, in place of the one in `padding`.        |
| `right-icon`                 | A gray arrow            | Address of the arrow to the next image. See [Arrows](#arrows).     |
| `tb-border`                  | `2px solid transparent` | Border of the thumbnails, such as `1px solid #dddddd`.             |
| `tb-border-radius`           | `6px`                   | Rounding of the corners of the thumbnails.                         |
| `tb-hover-border-color`      | `#fead0d`               | Color of the border of a thumbnail under the mouse.                |
| `tb-selected-border-color`   | `#cccccc`               | Color of the border of the thumbnail whose image shows.            |
| `tb-width`                   | `110px`                 | Width of the thumbnails, in pixels or percent.                     |
| `thumbnails`                 | `visible`               | `visible`, `supported` or `hidden`. See [Thumbnails](#thumbnails). |

The component passes its `border-radius`, `tb-border`, `tb-border-radius` and `tb-width` on to its images.

`<mj-carousel-image>` has these:

| Attribute          | Default              | Description                                                                          |
|--------------------|----------------------|--------------------------------------------------------------------------------------|
| `alt`              | Empty                | Text shown in place of the image and its thumbnail, and read by screen readers.      |
| `border-radius`    | That of the carousel | Rounding of the corners of the image.                                                |
| `css-class`        | None                 | CSS classes to add to the image. The thumbnail gets each with `-thumbnail` after it. |
| `href`             | None                 | Address the image opens, in a new window.                                            |
| `rel`              | None                 | `rel` of that link, such as `noopener`.                                              |
| `src`              | None                 | Address of the image.                                                                |
| `target`           | `_blank`             | Where the link of the thumbnail opens, in clients that can't select images.          |
| `tb-border`        | That of the carousel | Border of the thumbnail.                                                             |
| `tb-border-radius` | That of the carousel | Rounding of the corners of the thumbnail.                                            |
| `thumbnails-src`   | That of the image    | Address of a smaller image for the thumbnail.                                        |
| `title`            | None                 | Text shown on hover.                                                                 |

As in MJML, every other attribute is left out of the email.

To give all images the same attributes, set defaults for `<mj-carousel-image>` in an
[Attributes](../../Attributes/docs/README.md) component.

## Selecting an image

The arrows go to the previous and the next image, and start over at the end. A thumbnail selects its image with a click
or tap, and shows it for as long as the mouse is on it.

This takes no JavaScript, only hidden radio buttons and styles in the head. A client that leaves those styles out shows
the first image without arrows, and classic Outlook shows only that image. The keyboard can't select an image either, so
put the most important one first, and nothing in the others that readers can't do without.

The styles come from MJML, and are also meant to hide the arrows in Yahoo Mail and the thumbnails in Outlook.com.

## Thumbnails

They show below the image, `110px` wide each, and continue on the next line when they don't fit. `thumbnails` sets the
clients that show them:

| `thumbnails` | Where they show                                                             |
|--------------|-----------------------------------------------------------------------------|
| `visible`    | In every client but classic Outlook, also where they can't select an image. |
| `supported`  | Only where they can select an image.                                        |
| `hidden`     | Nowhere, which leaves only the arrows.                                      |

With `visible`, a tap on a thumbnail can take readers [out of the email](#phones) where it can't select an image, so
`supported` is the better choice for most emails.

Each thumbnail loads the whole image again unless it has a `thumbnails-src`:

```blade
<mj-carousel tb-width="80px" thumbnails="supported">
    <mj-carousel-image
        alt="A red bag"
        src="https://example.com/red.jpg"
        thumbnails-src="https://example.com/red-small.jpg"
    />
</mj-carousel>
```

## Arrows

The package comes with an arrow for each side, as PNGs of 192 by 192 pixels and less than 1 KB. The default ones are
gray, for a light background. There are white ones for a dark background:

```blade
<mj-carousel
    container-background-color="#1d3557"
    left-icon="{{ asset('vendor/mjml/carousel/previous-white.png') }}"
    right-icon="{{ asset('vendor/mjml/carousel/next-white.png') }}"
>
    <mj-carousel-image alt="A red bag" src="https://example.com/red.jpg" />
    <mj-carousel-image alt="A blue bag" src="https://example.com/blue.jpg" />
</mj-carousel>
```

Any other image works as well. Each is shown at the `icon-width`, so make it at least twice as wide to stay sharp on
phones. Screen readers call them "previous" and "next", as in MJML, in every language.

Emails load the arrows from `vendor/mjml/carousel` in the public folder of the app. They are published and served the
same way as the icons of the [Social](../../Social/docs/README.md#icons) component.

## Sizes

An image is as wide as its column, less the arrows where they show, so 512 of 600 pixels with the default ones. Give all
images the same width and height, as whatever is below the carousel moves otherwise, and make them twice as wide as they
show to stay sharp on phones.

A `padding` on the carousel doesn't make the image narrower in classic Outlook. Set it on the column instead.

Every image adds about 2.5 KB to the email. Gmail cuts off anything over 102 KB, so keep an eye on its
[size](../../../../docs/sending-emails.md#size) with several carousels.

## Phones

Images shrink to fit the screen, apart from the mobile site of Gmail. There, the one it shows stays as wide as the
column is on wider screens, and the whole email scrolls sideways. To make it fit, set its width on the element itself:

```blade
<mj-style inline="inline">
    .mj-carousel-image img { width: 100% !important; }
</mj-style>
```

An image is then never wider than its file, so one of 400 pixels no longer fills a column of 600. Files twice as wide as
the images show are large enough.

The mobile sites of Gmail and Outlook also [ignore the styles](../../Style/docs/README.md#phones) that select an image,
so they show the first one without arrows. The thumbnails are still there by default, but a tap on one closes the email
in Gmail and tries to open a new tab in Outlook. Set [`thumbnails`](#thumbnails) to `supported` to hide them there.

## Contents

Only images go directly in the component. Everything else written there is left out, HTML comments and
[Raw](../../Raw/docs/README.md) components included. An image has no contents, so text inside one is left out too.

## Email clients

MJML keeps a list of the [email clients that support `<mj-carousel>`](https://mjml.io/compatibility/mj-carousel) and
each of its attributes. It includes the apps of Gmail and Outlook, but not their mobile sites.

## Differences from MJML

The markup is the one MJML 5.4 renders, apart from its whitespace, with these exceptions:

- MJML loads its arrows from an image host. Here the app serves arrows of its own.
- MJML fails on a carousel with an HTML comment or an `<mj-raw>` in it. Here they are left out.
- MJML also drops the images inside an HTML tag it doesn't know, such as a `<div>`. Here only the tag is left out, and
  the images stay.
- An `icon-width` or `tb-width` without a number leaves out the `width` attribute, where MJML prints `NaN`.
- An `icon-width` or color with characters that could end the styles in the head, such as `;`, is left out of them.
- MJML reports `tb-width` on an image as unknown but uses it all the same. Here it isn't reported.
- MJML reports `thumbnails` on an image as unknown too, and uses it. Here it is reported and only the one of the
  carousel counts.
- According to its documentation, MJML hides the thumbnails by default. Its code shows them, and so does the package.
