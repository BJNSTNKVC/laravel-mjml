# Laravel MJML

An unofficial port of [MJML](https://mjml.io) for Laravel, written in pure Blade. Write emails with MJML's own tags
right in your views, next to the variables, loops and conditions you already use. They look right on phones and in
classic Outlook, and render in PHP alone, with no Node, binary or outside service.

<picture>
    <source
        media="(prefers-color-scheme: dark)"
        srcset="docs/images/dark.png"
    >
    <img
        src="docs/images/light.png"
        alt="Three emails made from the package's templates, and two more on phones"
    >
</picture>

## Requirements

- PHP 8.3 or later, with the DOM extension
- Laravel 12 or 13

## Quick start

Install the package:

```bash
composer require bjnstnkvc/mjml
```

Create a Mailable with a view of its own:

```bash
php artisan make:mail OrderShipped --view=mail.order-shipped
```

Write the email in `resources/views/mail/order-shipped.blade.php`:

```blade
<mjml lang="en">
    <mj-head>
        <mj-title>Your order</mj-title>
        <mj-preview>Your order is on its way.</mj-preview>
    </mj-head>
    <mj-body background-color="#f4f4f4">
        <mj-section background-color="#ffffff">
            <mj-column>
                <mj-text font-size="24px">Hello John Doe!</mj-text>
                <mj-text line-height="1.5">Lorem ipsum dolor sit amet. Your order is on its way.</mj-text>
                <mj-button href="https://example.com/orders/1">Track Order</mj-button>
            </mj-column>
        </mj-section>
    </mj-body>
</mjml>
```

There is nothing else to set up. The email becomes a complete HTML document that fits phones, with the same markup for
classic Outlook as MJML writes.

To begin with a finished design instead, copy one of the [templates](#templates) into your app:

```bash
php artisan mjml:template welcome
```

Already have emails in MJML? One command [converts](docs/converting-mjml.md) them.

## Components

Every component of MJML 5.4 is here, with the same attributes and defaults:

| Component                                                       | Tag                    | Description                                                      |
|-----------------------------------------------------------------|------------------------|------------------------------------------------------------------|
| [MJML](src/Components/Mjml/docs/README.md)                      | `<mjml>`               | Root of every email, which turns it into a complete document.    |
| [Body](src/Components/Body/docs/README.md)                      | `<mj-body>`            | Everything readers see, with its width and the color behind it.  |
| [Section](src/Components/Section/docs/README.md)                | `<mj-section>`         | A row of the email, with a color or an image behind it.          |
| [Column](src/Components/Column/docs/README.md)                  | `<mj-column>`          | Content side by side, which stacks on phones.                    |
| [Group](src/Components/Group/docs/README.md)                    | `<mj-group>`           | Columns that stay side by side on phones too.                    |
| [Wrapper](src/Components/Wrapper/docs/README.md)                | `<mj-wrapper>`         | Several sections in one block, with one background and border.   |
| [Hero](src/Components/Hero/docs/README.md)                      | `<mj-hero>`            | A large image with text and buttons on top of it.                |
| [Text](src/Components/Text/docs/README.md)                      | `<mj-text>`            | Text with the same font, size and line height everywhere.        |
| [Image](src/Components/Image/docs/README.md)                    | `<mj-image>`           | An image that fits its column, or the whole screen on phones.    |
| [Button](src/Components/Button/docs/README.md)                  | `<mj-button>`          | A link that looks like a button in every client.                 |
| [Table](src/Components/Table/docs/README.md)                    | `<mj-table>`           | Rows of data, written in plain HTML.                             |
| [Divider](src/Components/Divider/docs/README.md)                | `<mj-divider>`         | A horizontal line.                                               |
| [Spacer](src/Components/Spacer/docs/README.md)                  | `<mj-spacer>`          | Vertical space of the same height in every client.               |
| [Social](src/Components/Social/docs/README.md)                  | `<mj-social>`          | Links to social networks, with their icons.                      |
| [Navbar](src/Components/Navbar/docs/README.md)                  | `<mj-navbar>`          | A menu that can fold behind an icon on phones.                   |
| [Accordion](src/Components/Accordion/docs/README.md)            | `<mj-accordion>`       | Titles that open a text with a tap.                              |
| [Carousel](src/Components/Carousel/docs/README.md)              | `<mj-carousel>`        | Images to flip through with arrows or thumbnails.                |
| [Raw](src/Components/Raw/docs/README.md)                        | `<mj-raw>`             | HTML of your own, left as it is.                                 |
| [Include](src/Components/Include/docs/README.md)                | `<mj-include>`         | An MJML, CSS or HTML file that several emails share.             |
| [Head](src/Components/Head/docs/README.md)                      | `<mj-head>`            | Everything that applies to the whole email, such as those below. |
| [Title](src/Components/Title/docs/README.md)                    | `<mj-title>`           | Name of the email in browser tabs and for screen readers.        |
| [Preview](src/Components/Preview/docs/README.md)                | `<mj-preview>`         | The text inboxes show next to the subject.                       |
| [Font](src/Components/Font/docs/README.md)                      | `<mj-font>`            | A web font, loaded only when the email uses it.                  |
| [Breakpoint](src/Components/Breakpoint/docs/README.md)          | `<mj-breakpoint>`      | Screen width below which columns stack.                          |
| [Attributes](src/Components/Attributes/docs/README.md)          | `<mj-attributes>`      | Defaults for the attributes of other components.                 |
| [Style](src/Components/Style/docs/README.md)                    | `<mj-style>`           | CSS of your own, in the head or inline.                          |
| [HTML Attributes](src/Components/HtmlAttributes/docs/README.md) | `<mj-html-attributes>` | Attributes for any element of the finished email.                |

## Templates

Each page shows the email on desktop and on a phone. The templates take their font, and most of them their colors, from
your [theme](docs/theming.md), and [the guide](docs/templates.md) explains how to copy one.

- Any message: [Basic](src/Templates/Basic/docs/README.md), [Card](src/Templates/Card/docs/README.md),
  [One Page](src/Templates/OnePage/docs/README.md), [Welcome](src/Templates/Welcome/docs/README.md).
- News and stories: [Article Digest](src/Templates/ArticleDigest/docs/README.md),
  [Company Digest](src/Templates/CompanyDigest/docs/README.md), [Music News](src/Templates/MusicNews/docs/README.md),
  [Newsletter](src/Templates/Newsletter/docs/README.md), [Tech Blog](src/Templates/TechBlog/docs/README.md).
- Shops and offers: [Black Friday](src/Templates/BlackFriday/docs/README.md),
  [Loyalty Reward](src/Templates/LoyaltyReward/docs/README.md),
  [Online Store](src/Templates/OnlineStore/docs/README.md),
  [Product Carousel](src/Templates/ProductCarousel/docs/README.md),
  [Product Launch](src/Templates/ProductLaunch/docs/README.md),
  [Reactivation](src/Templates/Reactivation/docs/README.md), [Real Estate](src/Templates/RealEstate/docs/README.md),
  [Referral](src/Templates/Referral/docs/README.md), [Travel Deals](src/Templates/TravelDeals/docs/README.md).
- Places and events: [Art Exhibition](src/Templates/ArtExhibition/docs/README.md),
  [Location Opening](src/Templates/LocationOpening/docs/README.md),
  [Ticket Presale](src/Templates/TicketPresale/docs/README.md).
- Orders and appointments: [Appointment Alert](src/Templates/AppointmentAlert/docs/README.md),
  [Food Delivery](src/Templates/FoodDelivery/docs/README.md).
- Holidays: [Christmas](src/Templates/Christmas/docs/README.md),
  [Happy New Year](src/Templates/HappyNewYear/docs/README.md).

## Guides

- [Writing emails](docs/writing-emails.md): tags, loops, conditions, partials, components of your own and layouts.
- [Starting from a template](docs/templates.md): copying a ready-made email into the app and making it yours.
- [Theming](docs/theming.md): the colors, font and defaults of all emails in one place, or a theme for each.
- [Moving from MJML](docs/moving-from-mjml.md): the same email in both, and everything that works differently in Blade.
- [Converting MJML files](docs/converting-mjml.md): turning existing emails into Blade with one command.
- [Sending emails](docs/sending-emails.md): Mailables, notifications, queues, previews, images, size and tests.
- [Finding mistakes](docs/finding-mistakes.md): what is checked, where it is reported and how strict it is.
- [AI assistants](docs/ai-assistants.md): guidelines that teach coding assistants to write emails with the package.
- [Versioning](docs/versioning.md): what stays the same until version 2, and what can change before it.

## Changelog

See the [changelog](CHANGELOG.md) for what changed in each release.

## Contributing

See [contributing](CONTRIBUTING.md) to run the package locally.

## Credits

- [MJML](https://github.com/mjmlio/mjml) by Mailjet, which the components, their markup and the rules for nesting them
  are ported from.
- [Juice](https://github.com/Automattic/juice) by Automattic, which the code that puts CSS on the elements is ported
  from.
- [Simple Icons](https://simpleicons.org), where the icons of the social networks come from.

MJML is made by Mailjet. This package is a separate project, neither affiliated with Mailjet nor endorsed by them.

## License

The MIT License (MIT). See the [license file](LICENSE) for more information, and for the copyright notices of MJML and
Juice.
