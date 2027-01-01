# Table

The Table component shows rows of data, such as the items of an order or the days of a schedule, with the same font,
spacing and width in every email client. The rows are plain HTML.

| Desktop                                                                   | Phone                                                         |
|---------------------------------------------------------------------------|---------------------------------------------------------------|
| ![An order with its items, prices and total, desktop](images/desktop.png) | ![The same order on a narrow screen, phone](images/phone.png) |

## Usage

Put it in a [Column](../../Column/docs/README.md) component, with the rows in it:

```blade
<mj-column>
    <mj-table cellpadding="10" color="#1d3557" font-size="16px">
        <tr>
            <th align="left" scope="col" style="border-bottom: 2px solid #1d3557;">Item</th>
            <th align="right" scope="col" style="border-bottom: 2px solid #1d3557;">Price</th>
        </tr>
        <tr>
            <td>Lorem ipsum</td>
            <td align="right">$10.00</td>
        </tr>
    </mj-table>
</mj-column>
```

It renders, along with the row the column gives it:

```html
<tr>
    <td align="left" style="font-size: 0px; padding: 10px 25px; word-break: break-word;">
        <table
            border="0"
            cellpadding="10"
            cellspacing="0"
            style="color: #1d3557; font-family: Ubuntu, Helvetica, Arial, sans-serif; font-size: 16px; line-height: 22px; table-layout: auto; width: 100%; border: none;"
            width="100%"
        >
            <!-- Your rows -->
        </table>
    </td>
</tr>
```

## Attributes

| Attribute                    | Default                                | Description                                                                                    |
|------------------------------|----------------------------------------|------------------------------------------------------------------------------------------------|
| `align`                      | `left`                                 | Position of the table in its column: `left`, `center` or `right`. See [Alignment](#alignment). |
| `border`                     | `none`                                 | Border around the table, such as `1px solid #cccccc`. See [Borders](#borders).                 |
| `cellpadding`                | `0`                                    | Space inside the cells, in pixels without a unit.                                              |
| `cellspacing`                | `0`                                    | Space between the cells and around them, in pixels without a unit.                             |
| `color`                      | `#000000`                              | Color of the text.                                                                             |
| `container-background-color` | None                                   | Color behind the cell the table is in, padding included.                                       |
| `css-class`                  | None                                   | CSS classes to add to the cell the table is in.                                                |
| `font-family`                | `Ubuntu, Helvetica, Arial, sans-serif` | Fonts of the text, the first one available being used.                                         |
| `font-size`                  | `13px`                                 | Size of the text, in pixels.                                                                   |
| `line-height`                | `22px`                                 | Space between the lines, in pixels, percent or as a multiple of the size.                      |
| `padding`                    | `10px 25px`                            | Space around the table, in pixels or percent.                                                  |
| `padding-bottom`             | None                                   | Space below the table, in place of the one in `padding`.                                       |
| `padding-left`               | None                                   | Space left of the table, in place of the one in `padding`.                                     |
| `padding-right`              | None                                   | Space right of the table, in place of the one in `padding`.                                    |
| `padding-top`                | None                                   | Space above the table, in place of the one in `padding`.                                       |
| `role`                       | None                                   | `none` or `presentation` for tables without data. See [Screen readers](#screen-readers).       |
| `table-layout`               | `auto`                                 | How the columns get their widths: `auto`, `fixed`, `initial` or `inherit`.                     |
| `width`                      | `100%`                                 | Width of the table, in pixels, percent or `auto`. See [Width](#width).                         |

As in MJML, every other attribute is left out of the email. MJML also accepts `font-weight` and `vertical-align`, but
doesn't use them.

## Rows

Whatever is written inside the component goes into the email as it is, apart from
[spaces readers never see](../../../../docs/sending-emails.md#size). It can hold everything an HTML table can, such as
`<thead>`, `<tfoot>` and `<caption>`. Blade works there as anywhere else, so `{{ $name }}` is escaped and `@foreach`
repeats a row:

```blade
<mj-table cellpadding="10">
    @foreach($order->items as $item)
        <tr>
            <td>{{ $item->name }}</td>
            <td align="right">{{ $item->price }}</td>
        </tr>
    @endforeach
</mj-table>
```

The HTML isn't checked or changed, so close every tag you open, and keep text inside the cells, as browsers move
anything else out of the table.

Other components don't belong in a table.

## Alignment

`align` moves a table that is narrower than its column. It doesn't change the text in the cells: set `align` on each
`<td>` or `<th>` for that. Email clients center and embolden the text of a `<th>` by themselves.

## Borders

`border` draws a line around the whole table. For lines between the rows, give their cells a border, as the headings in
the example above have. A border on the `<tr>` itself is shorter to write, but it only shows without a `cellspacing`,
and not every email client draws it. The mobile sites of Gmail and Outlook don't, as they
[ignore the styles](../../Style/docs/README.md#phones) it needs.

## Width

A `width` in percent is a part of the column, less the `padding`, and follows it on phones. One in pixels stays the
same on phones too, so stay below what fits there, such as `280px`. With `auto`, the table is only as wide as its
contents.

Columns stack on phones, but the cells of a table never do, so keep a table to a few short columns. When they don't all
fit, words are broken in the middle, prices included. Set `white-space: nowrap` on the cells that have to stay whole:

```blade
<td align="right" style="white-space: nowrap;">{{ $item->price }}</td>
```

By default, the width of each column of the table follows from its contents. With `table-layout="fixed"`, they are all
equally wide, or as wide as the first row sets them.

## Screen readers

Screen readers announce the rows and columns of the table, which helps with data. Use `<th scope="col">` for the
headings, so they are read along with each cell. When a table only puts things side by side, set `role="presentation"`
to have it read as plain text.

## Fonts

A font named in `font-family` is loaded the same way as for a [Text](../../Text/docs/README.md#fonts) component.

## Email clients

MJML keeps a list of the [email clients that support `<mj-table>`](https://mjml.io/compatibility/mj-table) and each of
its attributes. It includes the apps of Gmail and Outlook, but not their mobile sites.

## Differences from MJML

The markup is the one MJML 5.4 renders, apart from its whitespace, with two exceptions:

- A `width` that isn't a number adds no `width` attribute, where MJML writes `width="NaN"`.
- A component written inside a table is rendered, while MJML leaves its tag as text.
