# Product Launch

A new product with a picture of its colors, what makes it special, and two colorful rows to order it or see its designs.

| Desktop                                                     | Phone                                                   |
|-------------------------------------------------------------|---------------------------------------------------------|
| ![The Product Launch template, desktop](images/desktop.png) | ![The Product Launch template, phone](images/phone.png) |

## Usage

Copy it into the app under a name of your own, such as `new-umbrella`:

```bash
php artisan mjml:template product-launch new-umbrella
```

See [Starting From a Template](../../../../docs/templates.md) for where the email and its images go.

## Contents

From top to bottom, each with a comment above it in the email:

| Part                   | Description                                                             |
|------------------------|-------------------------------------------------------------------------|
| Logo                   | Your logo on a dark bar.                                                |
| Product and its colors | Name of the product with a line above and below it, and a wide picture. |
| What makes it special  | A short text with two colored phrases and a button, next to a picture.  |
| Order                  | A picture next to a title, text and button, on a strong color.          |
| Designs                | The same on another color, with the picture on the other side.          |
| Large picture          | A picture from edge to edge.                                            |
| Link to the website    | The address of your website on a light bar.                             |
| Footer                 | Why the reader gets the email, your address and a link to unsubscribe.  |

On phones, the pictures of the two colorful rows are always above their text. The one of what makes it special
comes below its button instead.

The pictures of these rows have the color of their row as background, so change both together. The text of the
buttons has that color too.

The head of the email has the font and the style of texts, titles and buttons in `<mj-attributes>`, and the color of
links in `<mj-style>`. The title for browser tabs and the text inboxes show next to the subject are in the head too.

## Images

Replace these with your own. They are twice as large as they show, to look sharp on every screen:

| Image         | Size       | Description                                                              |
|---------------|------------|--------------------------------------------------------------------------|
| `logo.png`    | 256 × 50   | At the top. Transparent background, for a dark color behind it.          |
| `colors.png`  | 1200 × 470 | The product in each color. White background. Its height can be anything. |
| `bag.png`     | 600 × 560  | Next to what makes it special. White background.                         |
| `wind.png`    | 600 × 600  | Next to the button to order. The color of its row as background.         |
| `designs.png` | 600 × 600  | Next to the button to the designs. The color of its row as background.   |
| `walk.png`    | 1200 × 520 | The large picture. Its height can be anything.                           |

Every picture links to a page, so change those links along with the ones of the buttons.
