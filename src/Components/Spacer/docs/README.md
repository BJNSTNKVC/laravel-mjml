# Spacer

The Spacer component adds vertical space that is the same in every email client, where margins and empty lines have a
different height in each.

| Desktop                                                                                | Phone                                                     |
|----------------------------------------------------------------------------------------|-----------------------------------------------------------|
| ![Text with a small and a large space, both with a color, desktop](images/desktop.png) | ![The same spaces, just as high, phone](images/phone.png) |

The spaces only have a color here to show where they are.

## Usage

Put it between two other components in a [Column](../../Column/docs/README.md) component:

```blade
<mj-column>
    <mj-text font-size="28px" font-weight="700">Hello John Doe!</mj-text>
    <mj-spacer />
    <mj-text font-size="16px" line-height="1.6">Lorem ipsum dolor sit amet...</mj-text>
    <mj-spacer height="60px" />
    <mj-text>Ut enim ad minim veniam</mj-text>
</mj-column>
```

The second spacer renders, along with the row the column gives it:

```html
<tr>
    <td style="font-size: 0px; word-break: break-word;">
        <div style="height: 60px; line-height: 60px;">&#8202;</div>
    </td>
</tr>
```

## Attributes

| Attribute                    | Default | Description                                                        |
|------------------------------|---------|--------------------------------------------------------------------|
| `container-background-color` | None    | Color of the space, padding included.                              |
| `css-class`                  | None    | CSS classes to add to the cell the space is in.                    |
| `height`                     | `20px`  | Height of the space, in pixels.                                    |
| `padding`                    | None    | Space added around the height, in pixels or percent.               |
| `padding-bottom`             | None    | Space added below the height, in place of the one in `padding`.    |
| `padding-left`               | None    | Space added left of the height, in place of the one in `padding`.  |
| `padding-right`              | None    | Space added right of the height, in place of the one in `padding`. |
| `padding-top`                | None    | Space added above the height, in place of the one in `padding`.    |

As in MJML, every other attribute is left out of the email. MJML also accepts `border` and the four borders by side, but
doesn't use them.

## Height

The height stays the same on every screen. As in MJML, it can be in percent too, but there is nothing for it to be a
percentage of, so browsers show no space at all.

The [Text](../../Text/docs/README.md) component has a padding of its own, `10px` above and below, which comes on top of
the height. For a space of exactly that height, set the `padding` of the texts around it to `0 25px`.

A `padding` on the spacer makes the space higher as well: `height="30px" padding="10px"` takes up `50px`.

## Email clients

MJML keeps a list of the [email clients that support `<mj-spacer>`](https://mjml.io/compatibility/mj-spacer) and each of
its attributes. It includes the apps of Gmail and Outlook, but not their mobile sites.

## Differences from MJML

The markup is the one MJML 5.4 renders, apart from its whitespace. Anything written inside a spacer is left out in both.
MJML's documentation gives `0px` as the default height, while MJML itself uses `20px`, as this package does.

An `align` set with `<mj-all>` isn't printed around a spacer, as nothing in it shows.
