# Column

The Column component places content side by side within a section. Columns share the width of the section evenly unless
they set their own, and stack on top of each other on phones.

| Desktop                                                    | Phone                                             |
|------------------------------------------------------------|---------------------------------------------------|
| ![Three columns side by side, desktop](images/desktop.png) | ![Three columns stacked, phone](images/phone.png) |

## Usage

Put it in the [Section](../../Section/docs/README.md) component, with the content of the email in it:

```blade
<mj-section gutter="20px">
    <mj-column background-color="#f4f4f4" border-radius="8px" padding="20px">
        <mj-text font-size="20px">Lorem ipsum</mj-text>
        <mj-text line-height="1.5">Dolor sit amet, consectetur adipiscing elit...</mj-text>
    </mj-column>
    <mj-column background-color="#f4f4f4" border-radius="8px" padding="20px">
        <mj-text font-size="20px">Ut enim</mj-text>
        <mj-text line-height="1.5">Ad minim veniam, quis nostrud exercitation...</mj-text>
    </mj-column>
</mj-section>
```

Without its markup for classic Outlook, `<mj-column background-color="#f4f4f4">` next to another column renders:

```html
<div
    class="mj-column-per-50 mj-outlook-group-fix"
    style="font-size: 0px; text-align: left; direction: ltr; display: inline-block; vertical-align: top; width: 100%;"
>
    <table
        border="0"
        cellpadding="0"
        cellspacing="0"
        role="presentation"
        style="background-color: #f4f4f4; vertical-align: top;"
        width="100%"
    >
        <tbody>
            <!-- Your components, each in a row of its own -->
        </tbody>
    </table>
</div>
```

The width it has on wider screens is set in the head of the email:

```html
<style type="text/css">
    @media only screen and (min-width:480px) {
        .mj-column-per-50 { width:50% !important; max-width: 50%; }
    }
</style>
```

## Attributes

| Attribute                | Default | Description                                                                       |
|--------------------------|---------|-----------------------------------------------------------------------------------|
| `background-color`       | None    | Color behind the column.                                                          |
| `border`                 | None    | Border around the column, such as `1px solid #000000`.                            |
| `border-bottom`          | None    | Border below the column, in place of the one in `border`.                         |
| `border-left`            | None    | Border left of the column, in place of the one in `border`.                       |
| `border-radius`          | None    | Roundness of the corners. Classic Outlook keeps them square.                      |
| `border-right`           | None    | Border right of the column, in place of the one in `border`.                      |
| `border-top`             | None    | Border above the column, in place of the one in `border`.                         |
| `css-class`              | None    | CSS classes to add to the outermost tag of the column.                            |
| `direction`              | `ltr`   | Direction of the content: `ltr` or `rtl`.                                         |
| `inner-background-color` | None    | Color behind the content, inside the padding. Needs a padding.                    |
| `inner-border`           | None    | Border around the content, inside the padding. Needs a padding.                   |
| `inner-border-bottom`    | None    | Border below the content, in place of the one in `inner-border`.                  |
| `inner-border-left`      | None    | Border left of the content, in place of the one in `inner-border`.                |
| `inner-border-radius`    | None    | Roundness of the corners inside the padding.                                      |
| `inner-border-right`     | None    | Border right of the content, in place of the one in `inner-border`.               |
| `inner-border-top`       | None    | Border above the content, in place of the one in `inner-border`.                  |
| `padding`                | None    | Space around the content, in pixels or percent.                                   |
| `padding-bottom`         | None    | Space below the content, in place of the one in `padding`.                        |
| `padding-left`           | None    | Space left of the content, in place of the one in `padding`.                      |
| `padding-right`          | None    | Space right of the content, in place of the one in `padding`.                     |
| `padding-top`            | None    | Space above the content, in place of the one in `padding`.                        |
| `vertical-align`         | `top`   | Alignment next to taller columns: `top`, `middle` or `bottom`.                    |
| `width`                  | None    | Width of the column, in pixels or percent. Columns without one share what's left. |

As in MJML, every other attribute is left out of the email.

## Width

Columns without a `width` share the width of the section evenly, so three of them take a third each. A `width` in
percent is a share of the section, and one in pixels a fixed size. Nothing checks that the columns of a section add up,
so columns wider than it wrap onto the next line.

Prefer percentages, for a [Group](../../Group/docs/README.md) next to a column too. On desktop, Gmail often has less
room for an email than the window is wide, while media queries still go by the window. Columns in pixels keep their
width there, so they get cut off or wrap, while those in percent shrink along. In an email of 600 pixels, `33.3333%`
and `66.6667%` are as wide as `200px` and `400px`:

```blade
<mj-section>
    <mj-column width="33.3333%">...</mj-column>
    <mj-column width="66.6667%">...</mj-column>
</mj-section>
```

The padding and border of a column, and its inner border, are taken from its width, so its content gets what is left.

## Gutters

The `gutter` of the section puts space between its columns, without adding any before the first or after the last:

```blade
<mj-section gutter="20px">
    <mj-column>...</mj-column>
    <mj-column>...</mj-column>
    <mj-column>...</mj-column>
</mj-section>
```

Each column gives up its share of the gutters, so the row stays as wide as the section. Once the columns are stacked,
the gutter becomes the space between them.

## Padding

A column with a `padding` gets a table of its own around the content. The `background-color`, `border` and
`border-radius` then go on that table, and the `inner-` attributes style the content inside the padding:

```blade
<mj-column
    background-color="#f4f4f4"
    border-radius="8px"
    inner-background-color="#ffffff"
    inner-border-radius="4px"
    padding="10px"
>
    ...
</mj-column>
```

Without a padding, the `inner-` attributes aren't shown, though `inner-border` still takes from the width.

## Phones

Below 480 pixels, or the width set with the [Breakpoint](../../Breakpoint/docs/README.md) component, columns take the
whole width of the section and stack in the order they are written. To show them the other way around on wider screens,
set `direction="rtl"` on the section.

To keep columns side by side on phones too, put them in a [Group](../../Group/docs/README.md) component.

Email clients that ignore media queries show the stacked version on every screen, apart from classic Outlook, which
gets markup of its own. Setting `owa="desktop"` on the [MJML](../../Mjml/docs/README.md) component shows the desktop
version in older, self-hosted Outlook.com inboxes too.

## Classic Outlook

Classic Outlook ignores media queries, so each column gets a table cell of its own with a fixed width. Each class in
`css-class` is repeated on it with `-outlook` at the end, so `css-class="intro"` can be styled there through
`.intro-outlook`.

## Contents

Content components go directly in a column, each in a table row of its own. Sections and columns can't go in a column.
Text and HTML tags written there are left out, as they are by MJML. Wrap them in a
[Raw](../../Raw/docs/README.md) component to keep them.

HTML comments stay in the email. A component inside one still takes effect, so use a Blade comment (`{{-- --}}`) to
switch it off. In a section with a gutter, MJML counts HTML comments as columns when it shares out the gutters, so a
comment after the last column leaves a gutter after it too. This package does the same, so use Blade comments there.

## Email clients

MJML keeps a list of the [email clients that support `<mj-column>`](https://mjml.io/compatibility/mj-column) and each of
its attributes. It includes the apps of Gmail and Outlook, but not their mobile sites.

## Differences from MJML

The markup is the one MJML 5.4 renders, apart from its whitespace, with two exceptions:

- MJML also drops the components inside an HTML tag it doesn't know, such as a `<div>`. Here only the tag is left out,
  and the components stay.
- A component inside an HTML comment is rendered, while MJML leaves its tag as text.
