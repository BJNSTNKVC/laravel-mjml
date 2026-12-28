# Referral

A short email that rewards people for inviting friends, with a large image, an offer with a code to share and a button.

| Desktop                                               | Phone                                             |
|-------------------------------------------------------|---------------------------------------------------|
| ![The Referral template, desktop](images/desktop.png) | ![The Referral template, phone](images/phone.png) |

## Usage

Copy it into the app under a name of your own, such as `invite`:

```bash
php artisan mjml:template referral invite
```

See [Starting From a Template](../../../../docs/templates.md) for where the email and its images go.

## Contents

From top to bottom, each with a comment above it in the email:

| Part         | Description                                                                 |
|--------------|-----------------------------------------------------------------------------|
| Large image  | Fills the full width of the email, on phones too.                           |
| Introduction | Greeting with the name of the reader, and two lines that lead to the offer. |
| Offer        | The discount in large letters, the code to share and a button.              |
| Closing      | Regards from the sender.                                                    |

The name `John` and the code `JOHN20` are only examples. Put variables in their place, such as `{{ $name }}` and
`{{ $code }}`, and [pass them](../../../../docs/sending-emails.md) to the email.

The head of the email has the font and the colors of texts, the offer and the button, in `<mj-attributes>`. The title
for browser tabs and the text inboxes show next to the subject are in the head too.

There is no link to unsubscribe. Add one if you send the email to a mailing list, as many countries require it.

## Images

Replace this one with your own. It is twice as large as it shows, to look sharp on every screen:

| Image         | Size       | Description                                          |
|---------------|------------|------------------------------------------------------|
| `friends.png` | 1200 × 600 | At the top of the email. Its height can be anything. |
