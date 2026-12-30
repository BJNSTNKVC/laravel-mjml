# Reactivation

A short message for people who stopped using a service, with one strong reason to return and three offers below it.

| Desktop                                                   | Phone                                                 |
|-----------------------------------------------------------|-------------------------------------------------------|
| ![The Reactivation template, desktop](images/desktop.png) | ![The Reactivation template, phone](images/phone.png) |

## Usage

Copy it into the app under a name of your own, such as `come-back`:

```bash
php artisan mjml:template reactivation come-back
```

See [Starting From a Template](../../../../docs/templates.md) for where the email and its images go.

## Contents

From top to bottom, each with a comment above it in the email:

| Part    | Description                                                                               |
|---------|-------------------------------------------------------------------------------------------|
| Header  | Logo of the sender next to a slogan. On phones, the logo is on top.                       |
| Message | Large picture above a greeting, the reason to return and a line that leads to the offers. |
| Offers  | Three offers in a row, each with a picture, a name and a price. On phones, they stack.    |
| Closing | Goodbye and the name of the sender.                                                       |

To greet readers by name, put a variable in the greeting, such as `{{ $name }}`.

The head of the email has the font and the colors and sizes of texts, titles and names of offers, in
`<mj-attributes>`. The title for browser tabs and the text inboxes show next to the subject are in the head too.

The offers don't link anywhere yet. Add an `href` to their pictures, or a
[button](../../../Components/Button/docs/README.md) below them, so readers can return with one tap.

There is no link to unsubscribe. Add one if you send the email to a mailing list, as many countries require it.

## Images

Replace these with your own. They are twice as large as they show, to look sharp on every screen:

| Image          | Size      | Description             |
|----------------|-----------|-------------------------|
| `logo.png`     | 100 × 100 | In the header.          |
| `suitcase.png` | 380 × 380 | Above the message.      |
| `island.png`   | 300 × 300 | Above the first offer.  |
| `forest.png`   | 300 × 300 | Above the second offer. |
| `desert.png`   | 300 × 300 | Above the third offer.  |

The pictures are round in the files themselves, with transparent corners, as classic Outlook can't round an image.
