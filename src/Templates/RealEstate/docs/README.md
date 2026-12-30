# Real Estate

Homes for sale, each on a large picture with its price and a few facts, with short texts and tips in between.

| Desktop                                                  | Phone                                                |
|----------------------------------------------------------|------------------------------------------------------|
| ![The Real Estate template, desktop](images/desktop.png) | ![The Real Estate template, phone](images/phone.png) |

## Usage

Copy it into the app under a name of your own, such as `open-house`:

```bash
php artisan mjml:template real-estate open-house
```

See [Starting From a Template](../../../../docs/templates.md) for where the email and its images go.

## Contents

From top to bottom, each with a comment above it in the email:

| Part                   | Description                                                                     |
|------------------------|---------------------------------------------------------------------------------|
| Roof                   | Row of tiles across the top of the email.                                       |
| Title                  | What the email is about, with a short line below it.                            |
| Introduction           | First sentence in bold, next to a picture of keys.                              |
| First home             | Name on a large picture, next to a card with a price, three facts and a button. |
| Text next to a picture | Title, text and icon, with a picture on the right.                              |
| Path from the left     | Dashed line that starts at the edge of the email and leads to the next part.    |
| Text with a button     | Title, text and button in the middle, for people who want to sell.              |
| Path from the right    | The same line from the other side.                                              |
| Picture next to a text | Picture on the left, with a title, text and icon.                               |
| Tips                   | Title above three short texts in columns, which stack on phones.                |
| Second home            | Like the first one, with the card on the left.                                  |
| Logo                   | Closes the email.                                                               |
| Footer                 | Link to unsubscribe and your address, below the email.                          |

For more homes, copy the section of one of them. `direction="rtl"` on the second one puts its card on the left, while on
phones the name still comes first, with the card below it.

The name of a home starts below the picture, through the space at the top of its `padding`. The pictures keep the same
size on every screen and end in one color. Set `background-color` of the section to that color, so it carries on when a
card gets taller than the picture.

The head of the email has the fonts, the colors and the style of titles, names, prices and buttons in `<mj-attributes>`,
and the color of the link in the footer in `<mj-style>`. The title for browser tabs and the text inboxes show next to
the subject are in the head too.

Classic Outlook shows all corners square.

## Images

Replace these with your own. They are twice as large as they show, to look sharp on every screen:

| Image              | Size       | Description                                                               |
|--------------------|------------|---------------------------------------------------------------------------|
| `roof.png`         | 1200 × 112 | Across the top. The space between the lowest tiles is transparent.        |
| `keys.png`         | 480 × 240  | Next to the introduction.                                                 |
| `pool.png`         | 1200 × 800 | Behind the first home. Keep the subject in the top left.                  |
| `tree-house.png`   | 1200 × 800 | Behind the second home. Keep the subject in the top right.                |
| `eaves.png`        | 640 × 78   | On top of both cards. Large enough for phones, where the cards get wider. |
| `living-room.png`  | 648 × 648  | Next to the first text. Large enough for phones, where it gets wider.     |
| `front-door.png`   | 644 × 460  | Next to the second text. Large enough for phones too.                     |
| `box.png`          | 120 × 104  | Icon below the first text.                                                |
| `paint-roller.png` | 120 × 120  | Icon below the second text.                                               |
| `route.png`        | 600 × 80   | Path that starts at the left edge.                                        |
| `lane.png`         | 600 × 80   | Path that starts at the right edge.                                       |
| `logo.png`         | 280 × 80   | At the end. Transparent background.                                       |
