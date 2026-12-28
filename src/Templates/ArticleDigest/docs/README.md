# Article Digest

One lead article and three smaller ones below it, for a magazine or a blog. Each has a picture and a button of its own.

| Desktop                                                     | Phone                                                   |
|-------------------------------------------------------------|---------------------------------------------------------|
| ![The Article Digest template, desktop](images/desktop.png) | ![The Article Digest template, phone](images/phone.png) |

## Usage

Copy it into the app under a name of your own, such as `magazine`:

```bash
php artisan mjml:template article-digest magazine
```

See [Starting From a Template](../../../../docs/templates.md) for where the email and its images go.

## Contents

From top to bottom, each with a comment above it in the email:

| Part          | Description                                                                                       |
|---------------|---------------------------------------------------------------------------------------------------|
| Header        | Logo, with one line about the magazine, on a dark background.                                     |
| Lead article  | Picture on the left, and a title, text and button on the right. On phones, the picture is on top. |
| More articles | Three columns with a picture, title, text and button each, which stack on phones.                 |
| Footer        | Why readers get the email, your address, and links to the email online and to unsubscribe.        |

The pictures link to their article as well, so change the link of the button and the picture together. For three more
articles, copy the whole section of the smaller ones.

Keep the titles of the smaller articles to one line and their texts equally long, so the buttons line up.

The head of the email has the font and the style of titles, texts and buttons in `<mj-attributes>`, and the color of the
links in the footer in `<mj-style>`. The title for browser tabs and the text inboxes show next to the subject are in the
head too.

## Images

Replace these with your own. They are twice as large as they show, to look sharp on every screen:

| Image            | Size      | Description                                                                           |
|------------------|-----------|---------------------------------------------------------------------------------------|
| `logo.png`       | 256 × 50  | In the header. White with a transparent background, for the dark color behind it.     |
| `pottery.png`    | 500 × 640 | Next to the lead article. Its height can be anything.                                 |
| `knitting.png`   | 336 × 400 | Above the first of the three articles.                                                |
| `embroidery.png` | 336 × 400 | Above the second one.                                                                 |
| `carving.png`    | 336 × 400 | Above the third one. Give all three the same height, so the texts below them line up. |

The arches are part of the pictures, with transparent corners, so they show in classic Outlook too. Pictures with
square corners work as well.
