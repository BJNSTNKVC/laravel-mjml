# Product Carousel

A product in six colors that readers flip through in the email, an event next to its picture, and a free service.

| Desktop                                                       | Phone                                                     |
|---------------------------------------------------------------|-----------------------------------------------------------|
| ![The Product Carousel template, desktop](images/desktop.png) | ![The Product Carousel template, phone](images/phone.png) |

## Usage

Copy it into the app under a name of your own, such as `city-bike`:

```bash
php artisan mjml:template product-carousel city-bike
```

See [Starting From a Template](../../../../docs/templates.md) for where the email and its images go.

## Contents

From top to bottom, each with a comment above it in the email:

| Part                  | Description                                                            |
|-----------------------|------------------------------------------------------------------------|
| Announcement          | One line of news on a light bar.                                       |
| Logo                  | Your logo, with a link to your website.                                |
| Title and message     | A large title on two lines and a short text about the product.         |
| Product in each color | A picture per color, with arrows, a dot for each and their names.      |
| Links to the product  | Two underlined links below each other.                                 |
| Event                 | A picture next to a title, text and button.                            |
| Service               | A wide picture on top of a dark block with a title, text and link.     |
| Shops                 | A map pin and a link to your shops.                                    |
| Other products        | Three buttons next to each other.                                      |
| Social networks       | A closing line with links to your pages.                               |
| Help                  | Three small links in a row.                                            |
| Footer                | Why the reader gets the email, your address and a link to unsubscribe. |

On phones, the picture of the event fills the screen above its text and the three buttons stack. The small links stay
next to each other.

Clients that can't flip through the pictures show the first one, and classic Outlook leaves out the dots too. So put
the most popular color first, and keep the names of the colors in the text below. See the
[Carousel](../../../Components/Carousel/docs/README.md) component for more about this.

For another color, add a `<mj-carousel-image>` with its picture and dot. Seven dots fit on one row on most phones.

The head of the email has the fonts and the style of texts, titles, buttons and links in `<mj-attributes>`, and the
color of links, the space above the dots and the width of pictures on phones in `<mj-style>`. The title for browser tabs
and the text inboxes show next to the subject are in the head too.

## Images

Replace these with your own. They are about twice as large as they show, to look sharp on every screen:

| Image                      | Size       | Description                                                          |
|----------------------------|------------|----------------------------------------------------------------------|
| `logo.png`                 | 280 × 80   | At the top. Transparent background.                                  |
| `bike-*.png`               | 972 × 640  | The product, one for each color. All the same size, 486 or wider.    |
| `color-*.png`              | 100 × 100  | The dot of each color. Transparent, with some space around the dot.  |
| `previous.png`, `next.png` | 64 × 64    | The arrows next to the product. Transparent background.              |
| `ride.png`                 | 750 × 760  | Next to the event. Fills the screen on phones.                       |
| `workshop.png`             | 1200 × 560 | Above the service. Its lowest part has the color of the block below. |
| `pin.png`                  | 144 × 160  | Above the link to your shops. Transparent background.                |

The links all go to `https://example.com`, so change every one of them.
