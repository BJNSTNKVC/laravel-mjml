# One Page

Introduces a company in a single email, laid out like a small website, with its features, its work and a button to sign
up.

| Desktop                                               | Phone                                             |
|-------------------------------------------------------|---------------------------------------------------|
| ![The One Page template, desktop](images/desktop.png) | ![The One Page template, phone](images/phone.png) |

## Usage

Copy it into the app under a name of your own, such as `introduction`:

```bash
php artisan mjml:template one-page introduction
```

See [Starting From a Template](../../../../docs/templates.md) for where the email and its images go.

## Contents

From top to bottom, each with a comment above it in the email:

| Part     | Description                                                                                         |
|----------|-----------------------------------------------------------------------------------------------------|
| Top line | A short text and a link to the email online, side by side on phones too.                            |
| Header   | Logo of the sender next to links to its website. On phones, the logo is on top.                     |
| Banner   | Title, text and a button to sign up on an image, with a pale color behind it until the image loads. |
| Features | Three columns with an icon, a title and text. On phones, they are below each other.                 |
| Reasons  | Title above a line and text, on a dark background.                                                  |
| Work     | Picture on the left and a title, text and a button on the right. On phones, the picture is on top.  |
| Sender   | Why people get this email, and the address of the sender.                                           |

The background of each part fills the whole width of the screen, while its contents stay as wide as the email. For
backgrounds of that width too, remove `full-width` from the sections.

The head of the email has the font, the colors of texts, titles, links and buttons, and a class for small texts, in
`<mj-attributes>`, and the style of the link to the email online in `<mj-style>`. The title for browser tabs and the
text inboxes show next to the subject are in the head too.

There is no link to unsubscribe. Add one if you send the email to a mailing list, as many countries require it.

## Images

Replace these with your own. All but the one of the banner are twice as large as they show, to look sharp on every
screen:

| Image            | Size       | Description                                                                 |
|------------------|------------|-----------------------------------------------------------------------------|
| `logo.png`       | 280 × 80   | In the header.                                                              |
| `meadow.png`     | 1200 × 560 | Behind the banner. What doesn't fit is cut off, at the top or at the sides. |
| `light-bulb.png` | 100 × 100  | Icon of the first feature.                                                  |
| `compass.png`    | 100 × 100  | Icon of the second feature.                                                 |
| `umbrella.png`   | 100 × 100  | Icon of the third feature.                                                  |
| `shelf.png`      | 500 × 500  | Next to the text about your work. Its height can be anything.               |

Keep the image of the banner pale, as the text on it is dark. The icons are only decoration, so their `alt` is empty and
screen readers skip them.
