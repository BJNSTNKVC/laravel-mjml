@verbatim
## Laravel MJML

`bjnstnkvc/mjml` is a port of MJML 5.4 in Blade components. An email is a Blade view written with MJML's own tags and
attributes, and Laravel renders it in PHP when it is sent. Never install Node, the `mjml` npm package or another MJML
renderer for it, and never add a build step.

### Rules

- Start every email with `<mjml>`, and send it as the `view` of a Mailable or a `MailMessage`, never as `markdown`.
- Nest components as MJML does: `<mjml>` holds an optional `<mj-head>` and an `<mj-body>`, the body holds
  `<mj-section>`, `<mj-wrapper>` or `<mj-hero>`, a section holds `<mj-column>` or `<mj-group>`, and only columns and
  heroes hold content such as `<mj-text>`, `<mj-image>` and `<mj-button>`.
- Leave out the `width` of columns that are equally wide, and write others in percent, never in pixels, as Gmail often
  has less room for an email than the window is wide.
- Put text and HTML in `<mj-text>`, never directly in a body, section or column, where it is left out.
- Use only the attributes MJML has for a component. There is no `class` or `style`, so set `color`, `padding` and the
  like, or a `css-class` with rules in `<mj-style>`. Never use Tailwind, flexbox, grid or JavaScript.
- Write `@if`, `@foreach` and `@include` right between components, never inside `<mj-raw>` or a tag. To make an
  attribute depend on a value, bind it: `:background-color="$paid ? '#e6f4ea' : null"`.
- Close components without contents with `/>`, and write `alt=""` instead of a bare `alt`.
- Use full addresses for links and images, such as `{{ asset('images/logo.png') }}`, and PNG or JPG, never SVG.
- Take the colors and font of the brand from the theme in `config/mjml.php`, written as `var(--theme-primary)`,
  `var(--theme-accent)`, `var(--theme-text)` or `var(--theme-font)`. Never repeat them as hex colors or read them with
  `config()`. The package writes the value itself into the email.
- Never rely on CSS in the head alone, such as media queries, as the mobile sites of Gmail and Outlook ignore it. Give
  links in texts, images with `fluid-on-mobile` and carousels the rules for `<mj-style inline="inline">` in the
  `mjml-development` skill, and put the lines of a table on its cells, not on a `<tr>`.
- Set defaults for every email in the `attributes` of the theme, and those for one email in its `<mj-attributes>`.
- To start from a ready-made email, run `php artisan mjml:template`. To turn `.mjml` files into Blade emails, run
  `php artisan mjml:convert` instead of rewriting them by hand.
- Set `MJML_VALIDATION=strict` in tests, so a misspelled attribute or a misplaced component fails them.

### Example

```blade
<mjml lang="en">
    <mj-head>
        <mj-title>Order {{ $order->number }}</mj-title>
        <mj-preview>Your order is on its way.</mj-preview>
        <mj-attributes>
            <mj-all font-family="var(--theme-font)" />
            <mj-text color="var(--theme-text)" font-size="16px" line-height="1.5" />
            <mj-button background-color="var(--theme-accent)" />
        </mj-attributes>
    </mj-head>
    <mj-body background-color="#f4f4f4">
        <mj-section background-color="#ffffff">
            <mj-column>
                <mj-text>Hello {{ $order->customer }},</mj-text>
                <mj-text>Your order is on its way.</mj-text>
                <mj-button href="{{ $url }}">Track order</mj-button>
            </mj-column>
        </mj-section>
    </mj-body>
</mjml>
```

Use the `mjml-development` skill for the attributes of every component, and before writing or changing an email.
@endverbatim
