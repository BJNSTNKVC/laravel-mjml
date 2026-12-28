# Loyalty Reward

A thank-you for a loyal customer on a dark background, with a medal and a discount code that is hard to miss.

| Desktop                                                     | Phone                                                   |
|-------------------------------------------------------------|---------------------------------------------------------|
| ![The Loyalty Reward template, desktop](images/desktop.png) | ![The Loyalty Reward template, phone](images/phone.png) |

## Usage

Copy it into the app under a name of your own, such as `thanks`:

```bash
php artisan mjml:template loyalty-reward thanks
```

See [Starting From a Template](../../../../docs/templates.md) for where the email and its images go.

## Contents

From top to bottom, each with a comment above it in the email:

| Part                       | Description                                                                          |
|----------------------------|--------------------------------------------------------------------------------------|
| Link to the online version | For readers whose inbox doesn't show the email well.                                 |
| Reward                     | Card with the logo, the medal, a message, the code and links to the social networks. |
| Footer                     | Links to unsubscribe and to your website.                                            |

The name `John`, the code `REWARD20`, the discount and the date are only examples. Put variables in their place, such as
`{{ $name }}` and `{{ $code }}`, and [pass them](../../../../docs/sending-emails.md) to the email.

The code is a [Button](../../../Components/Button/docs/README.md) component without a link, so readers can select and
copy it. Give it an `href` to open your shop instead. Classic Outlook shows it and the card with square corners.

The head of the email has the font and the colors of texts and links, in `<mj-attributes>` and `<mj-style>`. The title
for browser tabs and the text inboxes show next to the subject are in the head too.

The links in the email open `https://example.com`. Replace them all, the one to unsubscribe included.

## Images

Replace these with your own. They are twice as large as they show, to look sharp on every screen:

| Image       | Size      | Description                                        |
|-------------|-----------|----------------------------------------------------|
| `logo.png`  | 100 × 100 | At the top of the card.                            |
| `medal.png` | 360 × 360 | Above the message, with a transparent background.  |

The icons of the social networks come with the package, so there is nothing to replace. They are white, so give them a
`background-color` if you make the card light.
