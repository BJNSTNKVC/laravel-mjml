# Ticket Presale

Tells fans when a presale starts, where to buy tickets and which password lets them in, with room for extras and
sponsors below.

| Desktop                                                     | Phone                                                   |
|-------------------------------------------------------------|---------------------------------------------------------|
| ![The Ticket Presale template, desktop](images/desktop.png) | ![The Ticket Presale template, phone](images/phone.png) |

## Usage

Copy it into the app under a name of your own, such as `summer-tour`:

```bash
php artisan mjml:template ticket-presale summer-tour
```

See [Starting From a Template](../../../../docs/templates.md) for where the email and its images go.

## Contents

From top to bottom, each with a comment above it in the email:

| Part                 | Description                                                                                        |
|----------------------|----------------------------------------------------------------------------------------------------|
| Top line             | A short text and a link to the email online, side by side on phones too.                           |
| Header               | Logo of the sender next to a title and text. On phones, the logo is on top.                        |
| Start of the presale | One line with the day and time the sale starts.                                                    |
| Tickets and password | Large picture with a button to buy tickets and the password at the bottom.                         |
| Extras               | Something else to buy, with its price, and a picture that links to another page.                   |
| Sponsors             | Button to a page about your sponsors, above a row of their logos. On phones, the logos are a list. |
| Good to know         | Title and text, such as the terms of the sale.                                                     |
| Contact              | Phone number, link to the privacy policy, logo and social networks.                                |
| Sender               | Why people get this email, and the address of the sender.                                          |

If every fan gets a password of their own, pass it to the email as a variable, such as `{{ $password }}`.

The head of the email has the font, the colors of texts, titles and buttons, and a class for small texts, in
`<mj-attributes>`, and the style of links in `<mj-style>`. The title for browser tabs and the text inboxes show next to
the subject are in the head too. That text tells people the password is inside, so change both together.

There is no link to unsubscribe. Add one if you send the email to a mailing list, as many countries require it.

## Images

Replace these with your own. They are twice as large as they show, to look sharp on every screen:

| Image            | Size       | Description                                                                                       |
|------------------|------------|---------------------------------------------------------------------------------------------------|
| `logo.png`       | 160 × 160  | In the header, and smaller next to the phone number, on another background.                       |
| `fairground.png` | 1200 × 900 | Behind the button and the password. Phones cut off the sides, so keep what matters in the middle. |
| `t-shirt.png`    | 280 × 280  | Next to the price.                                                                                |
| `campsite.png`   | 560 × 280  | On the right of the extras.                                                                       |
| `sponsor.png`    | 190 × 100  | Stands in for the logo of each sponsor.                                                           |

Keep the bottom of the large picture dark, as the password is white. Until the picture loads, a dark blue background
shows instead.

The icons of the social networks come with the package, so there is nothing to replace.
