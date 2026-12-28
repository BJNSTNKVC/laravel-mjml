# Card

One message with a button and nothing else around it, on a card with a picture across its middle.

| Desktop                                           | Phone                                         |
|---------------------------------------------------|-----------------------------------------------|
| ![The Card template, desktop](images/desktop.png) | ![The Card template, phone](images/phone.png) |

## Usage

Copy it into the app under a name of your own, such as `offer`:

```bash
php artisan mjml:template card offer
```

See [Starting From a Template](../../../../docs/templates.md) for where the email and its images go.

## Contents

From top to bottom, each with a comment above it in the email:

| Part                | Description                                                                             |
|---------------------|-----------------------------------------------------------------------------------------|
| Text above the card | One short line. Remove it if the card is enough by itself.                              |
| Header              | Name of the sender, with three links on the right. On phones, they are below the name.  |
| Title               | Large title, a short line below it and a sentence in bold.                              |
| Message             | Text and a button on the picture, with a light color behind them until the image loads. |
| Bottom of the card  | White space and a striped edge.                                                         |
| Footer              | Address of the sender and a link to unsubscribe.                                        |

The head of the email has the font and the styles of texts and the button in `<mj-attributes>`, and those of the links
in `<mj-style>`. The title for browser tabs and the text inboxes show next to the subject are in the head too.

## Images

Replace these with your own. They are twice as large as they show, to look sharp on every screen:

| Image         | Size       | Description                                               |
|---------------|------------|-----------------------------------------------------------|
| `train.png`   | 1200 × 800 | Behind the message. The top and sides are cut off to fit. |
| `point.png`   | 1200 × 80  | Point of the white part above, on top of the picture.     |
| `stripes.png` | 1200 × 40  | Bottom edge of the card.                                  |

The text and the button are on the plain upper part of the picture. The train fits in the space below the button, which
is the last `130px` of its `padding`. If your picture has more to show at the bottom, make that space larger.

Below its point, `point.png` is transparent. The point is white like the title above it, so if you change that color,
change it in the image too.
