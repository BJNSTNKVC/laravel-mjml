# Music News

A longer story, such as the one behind a new app or instrument, told in parts with a large picture above each text.

| Desktop                                                 | Phone                                               |
|---------------------------------------------------------|-----------------------------------------------------|
| ![The Music News template, desktop](images/desktop.png) | ![The Music News template, phone](images/phone.png) |

## Usage

Copy it into the app under a name of your own, such as `launch`:

```bash
php artisan mjml:template music-news launch
```

See [Starting From a Template](../../../../docs/templates.md) for where the email and its images go.

## Contents

From top to bottom, each with a comment above it in the email:

| Part            | Description                                                                             |
|-----------------|-----------------------------------------------------------------------------------------|
| Header          | Logo of the sender next to the month of the email, on phones too.                       |
| Introduction    | Greeting and a first sentence, on a dark background.                                    |
| First part      | Picture, title and text on a white background.                                          |
| Video           | Picture with a play button, title, text and a link to the video.                        |
| Second part     | Picture, title, text and a link to read more.                                           |
| Last part       | Picture, title, text and a button.                                                      |
| Closing         | Signed by the sender, on the same background as the introduction.                       |
| Social networks | Icons that link to your pages, in a row on phones too.                                  |
| Footer          | Links to the email online, to unsubscribe and to your privacy policy, and your address. |

The pictures link to a page as well. The titles are text rather than part of the pictures, so they show even where
images are blocked. To make the story longer, copy one of the parts.

Most email clients don't play videos, so the picture with the play button is an image that links to the video.

The head of the email has the font, the style of titles, texts and the button in `<mj-attributes>`, and the color of
links in `<mj-style>`. The title for browser tabs and the text inboxes show next to the subject are in the head too.

## Images

Replace these with your own. They are twice as large as they show, to look sharp on every screen:

| Image               | Size       | Description                                                          |
|---------------------|------------|----------------------------------------------------------------------|
| `logo.png`          | 280 × 80   | In the header.                                                       |
| `guitar.png`        | 1200 × 600 | Above the first part. Its height can be anything, as for the others. |
| `drums.png`         | 1200 × 600 | Above the text about the video. Its play button is part of it.       |
| `piano.png`         | 1200 × 600 | Above the second part.                                               |
| `record-player.png` | 1200 × 600 | Above the last part.                                                 |

The icons of the social networks come with the package, so there is nothing to replace.
