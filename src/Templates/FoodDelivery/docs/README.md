# Food Delivery

A receipt for an order that was delivered, with its products, total and address, and an offer for the next one.

| Desktop                                                    | Phone                                                  |
|------------------------------------------------------------|--------------------------------------------------------|
| ![The Food Delivery template, desktop](images/desktop.png) | ![The Food Delivery template, phone](images/phone.png) |

## Usage

Copy it into the app under a name of your own, such as `receipt`:

```bash
php artisan mjml:template food-delivery receipt
```

See [Starting From a Template](../../../../docs/templates.md) for where the email and its images go.

## Contents

From top to bottom, each with a comment above it in the email:

| Part                | Description                                                                                            |
|---------------------|--------------------------------------------------------------------------------------------------------|
| Link to the browser | For readers whose inbox doesn't show the email well.                                                   |
| Greeting            | Logo, title and text on the left and an image on the right. On phones, the image is at the bottom.     |
| Products            | Number of the order and a row for each product, with its quantity, name and price.                     |
| Total               | Costs of the products and the delivery, what they add up to and how it was paid.                       |
| Delivery            | Number of the delivery, both addresses, who delivered it and when.                                     |
| Offer               | Title, text and a button on the left and an image on the right. On phones, the image is at the bottom. |
| Contact             | Email address and phone number for questions.                                                          |

Each product is a section of its own. To list those of a real order, keep one of them and put a loop around it:

```blade
@foreach ($order->products as $product)
    <mj-section mj-class="row">
        <mj-group>
            <mj-column width="20%">
                <mj-text mj-class="label">{{ $product->quantity }} ×</mj-text>
            </mj-column>
            <mj-column width="55%">
                <mj-text>{{ $product->name }}</mj-text>
            </mj-column>
            <mj-column width="25%">
                <mj-text align="right">{{ $product->price }}</mj-text>
            </mj-column>
        </mj-group>
    </mj-section>
@endforeach
```

Gmail cuts off emails above 102 KB, which this one reaches at about 20 products.

The rows are in an [`<mj-group>`](../../../Components/Group/docs/README.md), so they stay rows on phones.

The head of the email has the font, the colors of texts and titles, and the backgrounds and spacing of the rows, in
`<mj-attributes>`. The greeting and the offer have their own. The style of links is in `<mj-style>`. The title for
browser tabs and the text inboxes show next to the subject are in the head too.

## Images

Replace these with your own. They are twice as large as they show, to look sharp on every screen:

| Image         | Size      | Description                                          |
|---------------|-----------|------------------------------------------------------|
| `logo.png`    | 100 × 100 | In the greeting.                                     |
| `bowl.png`    | 540 × 400 | Next to the greeting, with a transparent background. |
| `card.png`    | 88 × 56   | Next to how the order was paid.                      |
| `bicycle.png` | 88 × 88   | Next to who delivered it. A photo of them works too. |
| `coupons.png` | 540 × 330 | Next to the offer, with a transparent background.    |
