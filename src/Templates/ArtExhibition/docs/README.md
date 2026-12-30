# Art Exhibition

An invitation to an exhibition, with its dates, a quote, the place and hours, a large picture and a button for tickets.

| Desktop                                                     | Phone                                                   |
|-------------------------------------------------------------|---------------------------------------------------------|
| ![The Art Exhibition template, desktop](images/desktop.png) | ![The Art Exhibition template, phone](images/phone.png) |

## Usage

Copy it into the app under a name of your own, such as `summer-show`:

```bash
php artisan mjml:template art-exhibition summer-show
```

See [Starting From a Template](../../../../docs/templates.md) for where the email and its images go.

## Contents

From top to bottom, each with a comment above it in the email:

| Part                     | Description                                                           |
|--------------------------|-----------------------------------------------------------------------|
| Link to the email online | A line of small text on a dark bar.                                   |
| Exhibition               | Dates, title, logo and a text with a link.                            |
| Quote                    | A sentence in large letters on a strong color, below a pattern.       |
| Place and hours          | Address with a link to directions, and the opening hours.             |
| Picture                  | A picture from edge to edge.                                          |
| Tickets                  | Title, text with a link and a button, below a second pattern.         |
| Footer                   | Icons that link to your pages, the address and a link to unsubscribe. |

Both patterns hang from the top edge of their section. They have a transparent background, so the colors behind them can
change without new images. They only decorate, so their `alt` is empty and screen readers skip them.

The address is below the quote and in the footer, so change both.

The head of the email has the font and the style of texts and titles in `<mj-attributes>`, and the color of links in
`<mj-style>`: `link` for a white background, `link-dark` for a light color and `link-light` for a dark one. The title
for browser tabs and the text inboxes show next to the subject are in the head too.

## Images

Replace these with your own. They are twice as large as they show, to look sharp on every screen:

| Image         | Size       | Description                                                           |
|---------------|------------|-----------------------------------------------------------------------|
| `logo.png`    | 280 × 80   | Below the title. Transparent background, for a light color behind it. |
| `tiles.png`   | 480 × 96   | Pattern above the quote. Transparent background.                      |
| `gallery.png` | 1200 × 680 | The large picture. Its height can be anything.                        |
| `arches.png`  | 600 × 72   | Pattern above the tickets. Transparent background.                    |

The icons of the social networks come with the package, so there is nothing to replace.
