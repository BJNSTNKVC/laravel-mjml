# Happy New Year

A short greeting at the end of the year, with a large picture and a few words to thank readers without selling anything.

| Desktop                                                     | Phone                                                   |
|-------------------------------------------------------------|---------------------------------------------------------|
| ![The Happy New Year template, desktop](images/desktop.png) | ![The Happy New Year template, phone](images/phone.png) |

## Usage

Copy it into the app under a name of your own, such as `new-year`:

```bash
php artisan mjml:template happy-new-year new-year
```

See [Starting From a Template](../../../../docs/templates.md) for where the email and its images go.

## Contents

From top to bottom, each with a comment above it in the email:

| Part     | Description                                                        |
|----------|--------------------------------------------------------------------|
| Logo     | Logo of the sender on a colored band.                              |
| Greeting | Large picture with the greeting below it.                          |
| Message  | A sentence or two, signed by the sender.                           |
| Sender   | Name of the sender with a link, on a band in the color of the top. |
| Footer   | Why readers get the email, and a link to unsubscribe.              |

The greeting is text rather than an image, so it shows even where images are blocked.

The head of the email has the font and the style of the texts in `<mj-attributes>`, and the color of links in
`<mj-style>`. The title for browser tabs and the text inboxes show next to the subject are in the head too.

The greeting and the message are separate sections with the same background, so change the color of both.

## Images

Replace these with your own. They are twice as large as they show, to look sharp on every screen:

| Image           | Size       | Description                                        |
|-----------------|------------|----------------------------------------------------|
| `logo.png`      | 160 × 160  | At the top. The corners around it are transparent. |
| `fireworks.png` | 1100 × 800 | Above the greeting. Its height can be anything.    |
