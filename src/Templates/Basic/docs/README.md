# Basic

A plain starting point for almost any announcement, with a header, a banner, text and a row of icons.

| Desktop                                            | Phone                                          |
|----------------------------------------------------|------------------------------------------------|
| ![The Basic template, desktop](images/desktop.png) | ![The Basic template, phone](images/phone.png) |

## Usage

Copy it into the app under a name of your own, such as `welcome`:

```bash
php artisan mjml:template basic welcome
```

See [Starting From a Template](../../../../docs/templates.md) for where the email and its images go.

## Contents

From top to bottom, each with a comment above it in the email:

| Part               | Description                                                                           |
|--------------------|---------------------------------------------------------------------------------------|
| Header             | Name of the sender.                                                                   |
| Banner             | Title and a button on an image, with a dark color behind it until the image loads.    |
| Introduction       | Title, text and a button in a narrower column.                                        |
| Image next to text | Image on the left and a title with text on the right. On phones, the image is on top. |
| Icons              | Three icons in a row. On phones, they are below each other.                           |

The head of the email has the font and the colors of texts, titles and buttons, in `<mj-attributes>`. Only the banner
has its own. The title for browser tabs and the text inboxes show next to the subject are in the head too.

## Images

Replace these with your own. They are twice as large as they show, to look sharp on every screen:

| Image          | Size       | Description                                     |
|----------------|------------|-------------------------------------------------|
| `banner.png`   | 1200 × 600 | Behind the banner. What doesn't fit is cut off. |
| `photo.png`    | 400 × 400  | Next to the text.                               |
| `calendar.png` | 200 × 200  | First icon.                                     |
| `clock.png`    | 200 × 200  | Second icon.                                    |
| `map-pin.png`  | 200 × 200  | Third icon.                                     |
