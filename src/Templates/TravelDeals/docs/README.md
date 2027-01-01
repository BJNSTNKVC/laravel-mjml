# Travel Deals

Four trips of two kinds, each with a picture, a lower price and a button, below a banner that shows both kinds.

| Desktop                                                   | Phone                                                 |
|-----------------------------------------------------------|-------------------------------------------------------|
| ![The Travel Deals template, desktop](images/desktop.png) | ![The Travel Deals template, phone](images/phone.png) |

## Usage

Copy it into the app under a name of your own, such as `winter-trips`:

```bash
php artisan mjml:template travel-deals winter-trips
```

See [Starting From a Template](../../../../docs/templates.md) for where the email and its images go.

## Contents

From top to bottom, each with a comment above it in the email:

| Part                            | Description                                                            |
|---------------------------------|------------------------------------------------------------------------|
| Link to view the email online   | A short line, and a link for readers whose inbox shows no images.      |
| Logo                            | Your logo.                                                             |
| Menu                            | Four links in a row.                                                   |
| Banner with both kinds of trips | A picture in two halves, with a title on each.                         |
| Trips, one column for each kind | A title and two trips, with a picture, name, note, prices and button.  |
| Packing list and postcards      | Two pictures, each with a question and a link below.                   |
| Services                        | Three icons, each with a short text.                                   |
| Contact                         | Your logo next to two ways to reach you.                               |
| Address                         | Why the reader gets the email, your address and a link to unsubscribe. |

On phones, the second kind of trips goes below the first, and their pictures fill the width of the text. The menu folds
behind an icon where clients allow it, and stays a row of links elsewhere. See the
[Navbar](../../../Components/Navbar/docs/README.md) component for more about this.

For another trip, copy everything from an `<mj-image>` to the `<mj-spacer>` after its button. Give both columns as many
trips, and keep names and notes to one line each, so the buttons next to each other line up.

The `north` and `south` classes in `<mj-attributes>` have the color behind each kind of trip. The styles of texts,
titles, prices and buttons are there too, and `<mj-style>` has the color of links and the size of the old prices. The
title for browser tabs and the text inboxes show next to the subject are in the head as well.

## Images

Replace these with your own. They are at least twice as large as they show on desktop, to look sharp on every screen:

| Image              | Size       | Description                                                         |
|--------------------|------------|---------------------------------------------------------------------|
| `logo.png`         | 280 × 80   | At the top. Transparent background.                                 |
| `hero.png`         | 1200 × 680 | Behind the banner. Phones cut off the sides, so keep to the middle. |
| `cabins.png`       | 750 × 500  | First trip on the left.                                             |
| `fjord.png`        | 750 × 500  | Second trip on the left.                                            |
| `safari.png`       | 750 × 500  | First trip on the right.                                            |
| `canyon.png`       | 750 × 500  | Second trip on the right.                                           |
| `packing-list.png` | 750 × 480  | Above the link to the packing list.                                 |
| `postcard.png`     | 750 × 480  | Above the link to write about a trip.                               |
| `night-train.png`  | 96 × 96    | First service. Transparent, as are the next two.                    |
| `free-changes.png` | 96 × 96    | Second service.                                                     |
| `local-guide.png`  | 96 × 96    | Third service.                                                      |
| `logo-white.png`   | 256 × 50   | Next to the contacts. White, on a transparent background.           |

The titles of the banner are text on top of the picture, so leave the top left and the bottom right of it calm and dark.
Where images are blocked, they show on the background color of the section instead.

The links all go to `https://example.com`, and one to `trips@example.com`, so change every one of them.
