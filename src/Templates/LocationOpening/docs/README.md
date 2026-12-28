# Location Opening

The opening of a new shop, office or restaurant, with a picture that spans two colors, the address, the hours and a map.

| Desktop                                                       | Phone                                                     |
|---------------------------------------------------------------|-----------------------------------------------------------|
| ![The Location Opening template, desktop](images/desktop.png) | ![The Location Opening template, phone](images/phone.png) |

## Usage

Copy it into the app under a name of your own, such as `new-shop`:

```bash
php artisan mjml:template location-opening new-shop
```

See [Starting From a Template](../../../../docs/templates.md) for where the email and its images go.

## Contents

From top to bottom, each with a comment above it in the email:

| Part                | Description                                                                       |
|---------------------|-----------------------------------------------------------------------------------|
| Header              | Logo, city and address on a dark band across the screen, above half of a picture. |
| Rest of the picture | The other half, with a large title below it in the same color.                    |
| Invitation          | Title, greeting, text and a list of three reasons to come.                        |
| Buttons             | Two buttons of the same width, below each other.                                  |
| Pictures            | Text with a link, above two pictures side by side, which stack on phones.         |
| Address and hours   | Title and text above the address and the hours, which stack on phones.            |
| Map                 | Picture of a map, for a link to directions.                                       |
| Social networks     | Icons that link to your pages.                                                    |
| Footer              | Links to the email online, to your privacy policy and to unsubscribe.             |

The large picture is cut in two, as the band behind its upper half ends where the lower half begins. Both halves show
without space in between, so together they look like one picture.

To change the color below the picture, set `background-color` of its section and `container-background-color` of the
upper half to the color along the bottom edge of your own picture.

The address is in the header, next to the map and in the footer, so change all three.

The head of the email has the font and the style of texts, titles and buttons in `<mj-attributes>`, and the shadow of
the card and the color of links in `<mj-style>`. The title for browser tabs and the text inboxes show next to the
subject are in the head too.

Classic Outlook shows the buttons with square corners, and the card without a shadow.

## Images

Replace these with your own. They are twice as large as they show, to look sharp on every screen:

| Image               | Size       | Description                                                              |
|---------------------|------------|--------------------------------------------------------------------------|
| `logo.png`          | 256 × 50   | In the header. Transparent background, for a dark color behind it.       |
| `ribbon-top.png`    | 1200 × 380 | Upper half of the large picture.                                         |
| `ribbon-bottom.png` | 1200 × 220 | Lower half of the large picture, as wide as the upper one.               |
| `bread.png`         | 640 × 480  | First of the two pictures. Large enough for phones, where it gets wider. |
| `cake.png`          | 640 × 480  | Second of the two pictures, as large as the first one.                   |
| `map.png`           | 1040 × 540 | The map. Its height can be anything.                                     |

The icons of the social networks come with the package, so there is nothing to replace.
