# Starting From a Template

The package comes with ready-made emails, so a new one doesn't have to start from an empty file. A command copies one
into the app, where it is a Blade email like any other, yours to change.

## Templates

Each has a page with its previews, its contents and the images to replace:

| Template                                                              | Description                                                           |
|-----------------------------------------------------------------------|-----------------------------------------------------------------------|
| [Appointment Alert](../src/Templates/AppointmentAlert/docs/README.md) | The date of an appointment, with buttons to reschedule or cancel it.  |
| [Art Exhibition](../src/Templates/ArtExhibition/docs/README.md)       | An exhibition, with its dates, place, hours and a large picture.      |
| [Article Digest](../src/Templates/ArticleDigest/docs/README.md)       | One lead article, and three smaller ones with a picture each.         |
| [Basic](../src/Templates/Basic/docs/README.md)                        | A header, a banner, text and a row of icons.                          |
| [Black Friday](../src/Templates/BlackFriday/docs/README.md)           | A large image, one big offer with its code and a button.              |
| [Card](../src/Templates/Card/docs/README.md)                          | A single message with a button, on a card with a picture.             |
| [Christmas](../src/Templates/Christmas/docs/README.md)                | Holiday stories or recipes, each next to its picture.                 |
| [Company Digest](../src/Templates/CompanyDigest/docs/README.md)       | A round-up of articles, each with a picture and a summary.            |
| [Food Delivery](../src/Templates/FoodDelivery/docs/README.md)         | A receipt with products, a total and an address, and an offer.        |
| [Happy New Year](../src/Templates/HappyNewYear/docs/README.md)        | A greeting for the new year, with a large picture.                    |
| [Location Opening](../src/Templates/LocationOpening/docs/README.md)   | A new location, with its address, hours and map, and buttons.         |
| [Loyalty Reward](../src/Templates/LoyaltyReward/docs/README.md)       | A thank-you with a medal and a code that stands out.                  |
| [Music News](../src/Templates/MusicNews/docs/README.md)               | A longer story in parts, each with a large picture and a text.        |
| [Newsletter](../src/Templates/Newsletter/docs/README.md)              | A few stories with a picture each, a large image and social networks. |
| [One Page](../src/Templates/OnePage/docs/README.md)                   | A company on one page, with its features, work and a button.          |
| [Online Store](../src/Templates/OnlineStore/docs/README.md)           | A store with a menu, a grid of products with prices, and services.    |
| [Product Carousel](../src/Templates/ProductCarousel/docs/README.md)   | A product to flip through in several colors, an event and a service.  |
| [Product Launch](../src/Templates/ProductLaunch/docs/README.md)       | A new product in all of its colors and designs, with a few buttons.   |
| [Reactivation](../src/Templates/Reactivation/docs/README.md)          | A message with a large picture and three offers.                      |
| [Real Estate](../src/Templates/RealEstate/docs/README.md)             | Homes for sale with a large picture and a price each, and tips.       |
| [Referral](../src/Templates/Referral/docs/README.md)                  | A large image, an offer with a code to share and a button.            |
| [Tech Blog](../src/Templates/TechBlog/docs/README.md)                 | Reviews with a picture and a button each, and a few quick reads.      |
| [Ticket Presale](../src/Templates/TicketPresale/docs/README.md)       | When a presale starts, where to buy and the password to use.          |
| [Travel Deals](../src/Templates/TravelDeals/docs/README.md)           | Trips by kind, each with a picture, a price and a button.             |
| [Welcome](../src/Templates/Welcome/docs/README.md)                    | A wide image above a greeting, text and a button.                     |

## Copying one

List the templates, each with what it is for:

```bash
php artisan mjml:template
```

Then copy one under a name of your own:

```bash
php artisan mjml:template basic welcome
```

This writes `resources/views/mail/welcome.blade.php`, ready to edit and to [send](sending-emails.md) as `mail.welcome`.
Without a name, the email gets the name of the template.

Put dots or slashes in the name to use folders. Both `orders.shipped` and `orders/shipped` become `mail.orders.shipped`.
Apart from those, a name can have letters, numbers, hyphens and underscores.

## Colors and font

Templates take their main colors and font from the [theme](theming.md) of the app, so a copy has your brand from the
start. They write those as `var(--theme-primary)`, which you can keep or replace with a color of your own. The guide
lists [the few](theming.md#templates) that have their own colors or font.

## Images

The images of a template are placeholders. They are copied to a folder named after the email in the public folder of the
app, such as `public/images/mail/welcome`, and the email links to them there:

```blade
<mj-image alt="Logo" src="{{ asset('images/mail/welcome/logo.png') }}" />
```

Replace the files with your own, or change the links. Inboxes load these images from the app, so readers only see them
once it is online, with its address as the `APP_URL` in `.env`. To send an image along with the email instead,
[embed](sending-emails.md#images) it.

In dark mode, Outlook shows emails on an almost black background, but leaves images as they are. A dark logo on a
transparent background is hard to see there, so give yours a white outline, as those of the templates have. The outline
doesn't show on a white background.

## Options

| Option     | Description                                                      |
|------------|------------------------------------------------------------------|
| `--output` | Folder to write the email to, instead of `resources/views/mail`. |
| `--force`  | Overwrite the email and its images if they already exist.        |

Without `--force`, nothing you edited is ever overwritten. An email that already exists stops the command, and an image
that does stays as it is.

The images go to the same folder with `--output` as without it.

If MJML's own tags are [turned off](writing-emails.md#tags), the email uses the ones with `x-`.
