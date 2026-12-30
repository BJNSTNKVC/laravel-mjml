# Company Digest

A round-up of articles, such as those on the blog of a company, each with a picture and a short summary.

| Desktop                                                     | Phone                                                   |
|-------------------------------------------------------------|---------------------------------------------------------|
| ![The Company Digest template, desktop](images/desktop.png) | ![The Company Digest template, phone](images/phone.png) |

## Usage

Copy it into the app under a name of your own, such as `digest`:

```bash
php artisan mjml:template company-digest digest
```

See [Starting From a Template](../../../../docs/templates.md) for where the email and its images go.

## Contents

From top to bottom, each with a comment above it in the email:

| Part                     | Description                                                                        |
|--------------------------|------------------------------------------------------------------------------------|
| Header                   | What the email is about, next to a link to the email online, on phones too.        |
| Large image              | Picture as wide as the email, which links to your website.                         |
| Edition                  | A short sentence and the name of the edition, above two lines.                     |
| Introduction             | Greeting and a few sentences.                                                      |
| Editor                   | Portrait and name of whoever picked the articles, side by side on phones too.      |
| Articles                 | Four articles, each with a title, a summary and a small picture on the right.      |
| Large articles           | Three articles, each with a wide picture between its title and summary.            |
| Logo and social networks | Your logo next to icons that link to your pages, in a row on phones too.           |
| Footer                   | Your address and a link to unsubscribe.                                            |

On phones, the small pictures move above the titles of their articles. For more or fewer articles, copy or remove a
whole section. Titles and pictures both link to the article, so change the two together.

The head of the email has the font, the style of titles and texts and the lines between the parts in `<mj-attributes>`,
and the color of links in `<mj-style>`. The title for browser tabs and the text inboxes show next to the subject are in
the head too.

## Images

Replace these with your own. They are twice as large as they show, to look sharp on every screen:

| Image               | Size       | Description                                                                     |
|---------------------|------------|---------------------------------------------------------------------------------|
| `newsstand.png`     | 1200 × 520 | The large image. Its height can be anything.                                    |
| `portrait.png`      | 120 × 120  | Next to the name of the editor. Its corners are transparent, so it shows round. |
| `telescope.png`     | 200 × 200  | Next to the first article.                                                      |
| `beehive.png`       | 200 × 200  | Next to the second article.                                                     |
| `paper-plane.png`   | 200 × 200  | Next to the third article.                                                      |
| `hourglass.png`     | 200 × 200  | Next to the fourth article.                                                     |
| `wind-turbines.png` | 1100 × 340 | In the first large article. Its height can be anything, as for the other two.   |
| `planets.png`       | 1100 × 340 | In the second large article.                                                    |
| `reef.png`          | 1100 × 340 | In the third large article.                                                     |
| `logo.png`          | 280 × 80   | At the bottom, next to the social networks.                                     |

The icons of the social networks come with the package, so there is nothing to replace.
