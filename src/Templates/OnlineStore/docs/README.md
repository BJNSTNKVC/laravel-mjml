# Online Store

A store with a menu, a grid of products with prices and buttons, two featured products and a few services.

| Desktop                                                   | Phone                                                 |
|-----------------------------------------------------------|-------------------------------------------------------|
| ![The Online Store template, desktop](images/desktop.png) | ![The Online Store template, phone](images/phone.png) |

## Usage

Copy it into the app under a name of your own, such as `new-arrivals`:

```bash
php artisan mjml:template online-store new-arrivals
```

See [Starting From a Template](../../../../docs/templates.md) for where the email and its images go.

## Contents

From top to bottom, each with a comment above it in the email:

| Part                     | Description                                                              |
|--------------------------|--------------------------------------------------------------------------|
| Logo and menu            | Your logo next to three links.                                           |
| Banner                   | A title, text and button next to a large picture.                        |
| Promise                  | An icon next to one line, with the end of it in color.                   |
| Products, three in a row | Six products, each with a picture, name, short note, price and button.   |
| Featured products        | Two products next to a large picture, one on the left, one on the right. |
| Collection               | A title and two more products, with larger pictures.                     |
| Services                 | Three icons, each with a name and a short text.                          |
| Footer                   | Your logo, a link and links to your pages on social networks.            |
| Address                  | Why the reader gets the email, your address and a link to unsubscribe.   |

On phones, products and services go below each other, and the pictures of the banner and the featured products fill the
screen. The menu folds behind an icon where clients allow it, and stays a row of links elsewhere. See the
[Navbar](../../../Components/Navbar/docs/README.md) component for more about this.

For another product, copy a `<mj-column>` of the grid, and start a new `<mj-section>` after every third one. Keep names
and notes to one line each, so the prices and buttons of a row line up.

The head of the email has the fonts and the style of texts, titles, prices, buttons and links in `<mj-attributes>`, and
the color of links in `<mj-style>`. The title for browser tabs and the text inboxes show next to the subject are in the
head too.

## Images

Replace these with your own. They are about twice as large as they show, to look sharp on every screen:

| Image                  | Size      | Description                                                    |
|------------------------|-----------|----------------------------------------------------------------|
| `logo.png`             | 280 × 80  | At the top. Transparent background.                            |
| `greenhouse.png`       | 800 × 760 | In the banner. Its top has the color of the section behind it. |
| `heart.png`            | 120 × 120 | Next to the promise. Transparent background.                   |
| `cactus.png`           | 300 × 340 | First product. Transparent, as are the next five.              |
| `monstera.png`         | 300 × 340 | Second product.                                                |
| `snake-plant.png`      | 300 × 340 | Third product.                                                 |
| `coin-plant.png`       | 300 × 340 | Fourth product.                                                |
| `string-of-pearls.png` | 300 × 340 | Fifth product.                                                 |
| `watering-can.png`     | 300 × 340 | Sixth product.                                                 |
| `terrarium.png`        | 750 × 800 | First featured product, on the color of its section.           |
| `orchid.png`           | 750 × 800 | Second featured product, on the color of its section.          |
| `pots.png`             | 440 × 360 | First product of the collection. Transparent background.       |
| `mister.png`           | 440 × 360 | Second product of the collection. Transparent background.      |
| `doctor.png`           | 160 × 160 | First service. Transparent, as are the next two.               |
| `returns.png`          | 160 × 160 | Second service.                                                |
| `care-card.png`        | 160 × 160 | Third service.                                                 |
| `logo-white.png`       | 256 × 50  | In the footer. White, on a transparent background.             |

The links all go to `https://example.com`, so change every one of them.
