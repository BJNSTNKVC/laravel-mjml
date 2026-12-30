# Black Friday

A sale email with a single offer that stands out: a large image, the discount and its code, and one button, all on a
dark background.

| Desktop                                                   | Phone                                                 |
|-----------------------------------------------------------|-------------------------------------------------------|
| ![The Black Friday template, desktop](images/desktop.png) | ![The Black Friday template, phone](images/phone.png) |

## Usage

Copy it into the app under a name of your own, such as `sale`:

```bash
php artisan mjml:template black-friday sale
```

See [Starting From a Template](../../../../docs/templates.md) for where the email and its images go.

## Contents

From top to bottom, each with a comment above it in the email:

| Part        | Description                                                                                                               |
|-------------|---------------------------------------------------------------------------------------------------------------------------|
| Header      | Logo of the sender above a menu with three links, from the [Navbar](../../../Components/Navbar/docs/README.md) component. |
| Large image | A picture from edge to edge.                                                                                              |
| Offer       | Name of the sale, the discount, the code to use and a button to the shop.                                                 |
| Conditions  | Small print about the offer. The asterisk after the discount points to it.                                                |

The menu stays in a row on phones. For more than a few links, fold them behind an icon with `hamburger="hamburger"`, as
in [Phones](../../../Components/Navbar/docs/README.md#phones), and give the icon a light color with `ico-color`.

The head of the email has the font and the colors and sizes of texts, links and the button, in `<mj-attributes>`. The
title for browser tabs and the text inboxes show next to the subject are in the head too. The dark background is the
`background-color` of each section, so change it in all four.

There is no link to unsubscribe. Add one if you send the email to a mailing list, as many countries require it.

## Images

Replace these with your own. They are twice as large as they show, to look sharp on every screen:

| Image       | Size       | Description                                  |
|-------------|------------|----------------------------------------------|
| `logo.png`  | 100 × 100  | In the header.                               |
| `gifts.png` | 1200 × 700 | The large image. Its height can be anything. |

The rounded corners of the logo are transparent in the file itself, so it fits any background color.
