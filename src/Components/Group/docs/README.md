# Group

The Group component keeps columns side by side on every screen. Columns directly in a section stack on phones, which is
not always wanted, such as for a row of icons or a price next to its product.

| Desktop                                                              | Phone                                                         |
|----------------------------------------------------------------------|---------------------------------------------------------------|
| ![Products with their price at the end, desktop](images/desktop.png) | ![The same products in one row each, phone](images/phone.png) |

## Usage

Put it in the [Section](../../Section/docs/README.md) component, with [Columns](../../Column/docs/README.md) in it:

```blade
<mj-section>
    <mj-group background-color="#f4f4f4">
        <mj-column vertical-align="middle" width="20%">
            <mj-image src="https://example.com/product.png" alt="" padding="15px 0 15px 15px" />
        </mj-column>
        <mj-column vertical-align="middle" width="55%">
            <mj-text font-size="16px" font-weight="bold">Lorem ipsum</mj-text>
        </mj-column>
        <mj-column vertical-align="middle" width="25%">
            <mj-text align="right" font-size="16px">$10.00</mj-text>
        </mj-column>
    </mj-group>
</mj-section>
```

Without its markup for classic Outlook, `<mj-group background-color="#f4f4f4">` renders:

```html
<div
    class="mj-column-per-100 mj-outlook-group-fix"
    style="font-size: 0; line-height: 0; text-align: left; display: inline-block; width: 100%; direction: ltr; background-color: #f4f4f4;"
>
    <!-- Your columns -->
</div>
```

Each column inside has its width on phones on its own tag, such as `width: 20%`, instead of the `100%` it would have
outside of a group.

## Attributes

| Attribute          | Default | Description                                                                   |
|--------------------|---------|-------------------------------------------------------------------------------|
| `background-color` | None    | Color behind the columns.                                                     |
| `css-class`        | None    | CSS classes to add to the outermost tag of the group.                         |
| `direction`        | `ltr`   | Direction the columns are laid out in: `ltr` or `rtl`.                        |
| `vertical-align`   | None    | Alignment next to taller columns and groups: `top`, `middle` or `bottom`.     |
| `width`            | None    | Width of the group, in pixels or percent. Without one, it gets an even share. |

As in MJML, every other attribute is left out of the email. To add space around the columns, set a `padding` on them or
on the section.

`vertical-align` moves the whole group. To align the columns with each other, set it on each of them instead. With
`middle`, set it on the taller column next to the group too, as browsers only center the two on each other then.

## Width

A group takes the place of a column in its section. On its own it is as wide as the section, and next to a column or
another group it shares the width evenly, unless it has a `width`. Below 480 pixels, or the width set with the
[Breakpoint](../../Breakpoint/docs/README.md) component, it takes the whole width and stacks with those next to it.
Only the columns inside stay side by side.

The columns share the width of the group the same way, and their `width` in percent is a part of the group rather than
of the section. Prefer percentages there: a `width` in pixels becomes a part of the group on phones, so `100px` in a
group of 600 pixels is 63 pixels wide on a screen of 375.

Phones are narrow, so keep a group to a few columns with little in them. Their widths should add up to 100% at most, as
those that don't fit move to the next line.

## Gutters

The `gutter` of the section also puts space between the columns of a group, on phones too:

```blade
<mj-section gutter="20px">
    <mj-group>
        <mj-column>...</mj-column>
        <mj-column>...</mj-column>
    </mj-group>
</mj-section>
```

As in MJML, there are two limits:

- The gutter adds no space between the group itself and a column next to it. Set a `padding` on the columns for that.
- The cells classic Outlook gets leave the gutter out.

## Order of the columns

`direction="rtl"` lays out the columns from right to left. As they never stack, that is their order on phones too. The
`direction` of the section only changes the order of the groups and columns directly in it.

## Classic Outlook

Classic Outlook ignores media queries, so the group gets a table there with a cell of a fixed width for each column.
Each class in `css-class` is repeated on the cell around the group with `-outlook` at the end, so `css-class="intro"`
can be styled there through `.intro-outlook`.

## Contents

Only columns go directly in a group, and groups can't go in other groups. Text and HTML tags written there are left
out, as they are by MJML. Wrap them in a [Raw](../../Raw/docs/README.md) component to keep them.

HTML comments stay in the email. A component inside one still takes effect, so use a Blade comment (`{{-- --}}`) to
switch it off. As in a section, a comment in a group with gutters counts as a column when the gutters are shared out.

## Email clients

MJML keeps a list of the [email clients that support `<mj-group>`](https://mjml.io/compatibility/mj-group) and each of
its attributes. It includes the apps of Gmail and Outlook, but not their mobile sites.

## Differences from MJML

The markup is the one MJML 5.4 renders, apart from its whitespace, with three exceptions:

- A `padding` set with `<mj-all>` doesn't change a group. MJML takes it off the width of the columns inside without
  adding the space anywhere.
- MJML also drops the components inside an HTML tag it doesn't know, such as a `<div>`. Here only the tag is left out,
  and the components stay.
- A component inside an HTML comment is rendered, while MJML leaves its tag as text.

MJML drops the decimals of a group's `width` from its class but not from its rule in the head, and so does this package.
Two groups in one email with widths such as `33%` and `33.5%` therefore both get the last of the two.
