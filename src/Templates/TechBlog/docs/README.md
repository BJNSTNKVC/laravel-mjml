# Tech Blog

An overview of what a blog published, such as reviews of gadgets, each with a picture, a topic, a summary and a button.

| Desktop                                                | Phone                                              |
|--------------------------------------------------------|----------------------------------------------------|
| ![The Tech Blog template, desktop](images/desktop.png) | ![The Tech Blog template, phone](images/phone.png) |

## Usage

Copy it into the app under a name of your own, such as `reviews`:

```bash
php artisan mjml:template tech-blog reviews
```

See [Starting From a Template](../../../../docs/templates.md) for where the email and its images go.

## Contents

From top to bottom, each with a comment above it in the email:

| Part                  | Description                                                                             |
|-----------------------|-----------------------------------------------------------------------------------------|
| Space above the email | Keeps the rounded corners of the header away from the edge of the screen.               |
| Header                | Logo, title and month of the email, on a dark background with a picture.                |
| Main article          | Picture as wide as the text, with its topic below it, a title, a summary and a button.  |
| Two articles          | The same in two columns, which stack on phones.                                         |
| Quick reads           | Three titles that link to their article, each with a summary, with lines between them.  |
| Footer                | Links to the email online and to unsubscribe, and your address, on the dark background. |

The pictures link to their article as well, so change the link of the button and the picture together. For more
articles, copy a whole section. The narrow column between the two articles is the space between them.

The head of the email has the font and the style of topics, titles, texts and buttons in `<mj-attributes>`, and the
rounded corner below each picture and the color of links in `<mj-style>`. The title for browser tabs and the text
inboxes show next to the subject are in the head too.

Classic Outlook shows all corners square.

## Images

Replace these with your own. They are twice as large as they show, to look sharp on every screen:

| Image         | Size       | Description                                                                       |
|---------------|------------|-----------------------------------------------------------------------------------|
| `circuit.png` | 1200 × 680 | Behind the header. Phones cut off its sides, so keep what matters in the middle.  |
| `logo.png`    | 256 × 50   | In the header. White with a transparent background, for the dark color behind it. |
| `printer.png` | 1072 × 460 | In the main article. Its height can be anything.                                  |
| `drone.png`   | 640 × 440  | In the first of the two articles. Large enough for phones, where it gets wider.   |
| `robot.png`   | 640 × 440  | In the second one. Give both the same height, so the texts below them line up.    |
