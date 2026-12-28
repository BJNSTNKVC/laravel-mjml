# Welcome

A first email for people who just signed up, with a wide image, a greeting and one button to get them going.

| Desktop                                              | Phone                                            |
|------------------------------------------------------|--------------------------------------------------|
| ![The Welcome template, desktop](images/desktop.png) | ![The Welcome template, phone](images/phone.png) |

## Usage

Copy it into the app under a name of your own, such as `signed-up`:

```bash
php artisan mjml:template welcome signed-up
```

See [Starting From a Template](../../../../docs/templates.md) for where the email and its images go.

## Contents

From top to bottom, each with a comment above it in the email:

| Part    | Description                                                                                 |
|---------|---------------------------------------------------------------------------------------------|
| Image   | Wide image with the logo of the sender, from edge to edge on every screen.                  |
| Title   | One large line, which takes two on phones.                                                  |
| Message | Greeting in a color of its own, an opening line, text, a button and the name of the sender. |

The head of the email has the font and the colors of texts and the button, in `<mj-attributes>`. Only the greeting has
its own. The title for browser tabs and the text inboxes show next to the subject are in the head too.

The title and the message are separate sections with the same background, so change the color of both.

## Images

Replace this with your own. It is twice as large as it shows, to look sharp on every screen:

| Image          | Size       | Description                                                  |
|----------------|------------|--------------------------------------------------------------|
| `balloons.png` | 1200 × 400 | At the top, with the logo in it. Its height can be anything. |

If your image has no logo in it, change its `alt` text from the name of the sender to what it shows.
