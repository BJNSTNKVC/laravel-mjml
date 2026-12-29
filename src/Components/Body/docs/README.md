# Body

The Body component holds everything readers see. It sets how wide the email is and the color behind it, and every
section inside takes its available width from here.

| Desktop                                                       | Phone                                                     |
|---------------------------------------------------------------|-----------------------------------------------------------|
| ![An email on a gray background, desktop](images/desktop.png) | ![An email on a gray background, phone](images/phone.png) |

## Usage

Put it directly inside `<mjml>`, with the sections of the email in it:

```blade
<mjml lang="en">
    <mj-body background-color="#f4f4f4">
        <mj-section background-color="#ffffff">
            <mj-column>
                <mj-text font-size="20px">Hello John Doe!</mj-text>
                <mj-text line-height="1.5">Lorem ipsum dolor sit amet, consectetur adipiscing elit...</mj-text>
            </mj-column>
        </mj-section>
        <mj-section>
            <mj-column>
                <mj-text align="center">Sent to john@example.com</mj-text>
            </mj-column>
        </mj-section>
    </mj-body>
</mjml>
```

The body itself renders:

```html
<body style="word-spacing: normal; background-color: #f4f4f4;">
    <div
        lang="en"
        dir="auto"
        role="article"
        aria-roledescription="email"
        style="word-spacing: normal; background-color: #f4f4f4;"
    >
        <!-- Your sections -->
    </div>
</body>
```

Webmail clients remove the `<body>` tag, so the color is set once more on the `<div>`. The same goes for the language
and direction, which come from the [MJML](../../Mjml/docs/README.md) component. The
[title](../../Title/docs/README.md) of the email, if it has one, becomes the `aria-label` of the `<div>`, and its
[preview](../../Preview/docs/README.md) goes in a hidden `<div>` before this one.

## Attributes

| Attribute          | Default | Description                                                 |
|--------------------|---------|-------------------------------------------------------------|
| `background-color` | None    | Color behind the email, filling the whole screen.           |
| `css-class`        | None    | CSS classes to add to the `<body>` tag.                     |
| `id`               | None    | ID of the `<body>` tag.                                     |
| `width`            | `600px` | Width of the email, in pixels. Narrower screens use it all. |

As in MJML, every other attribute is left out of the email.

## Width

The width isn't set on the body itself. Each section inside takes it as its largest width and stays centered, while the
background color fills the rest of the screen:

```blade
<mj-body width="700px">
    ...
</mj-body>
```

Most emails are 600 pixels wide, as that fits the reading pane of nearly every email client. Percentages aren't
supported.

## Contents

[Sections](../../Section/docs/README.md), [wrappers](../../Wrapper/docs/README.md) and
[heroes](../../Hero/docs/README.md) go directly in the body. Text and HTML tags written there are left out, as they are
by MJML. Wrap them in a [Raw](../../Raw/docs/README.md) component to keep them.

HTML comments stay in the email. A component inside one still takes effect, so use a Blade comment (`{{-- --}}`) to
switch it off.

## More than one

Only the first `<mj-body>` directly inside `<mjml>` counts, and any other next to it is left out. Without one, the
email is empty.

A body inside another component is a [mistake](../../../../docs/finding-mistakes.md), but the email still renders. As in
MJML, that body stays where it was written, `<body>` tag included.

## Differences from MJML

The markup is the one MJML 5.4 renders, apart from its whitespace, with three exceptions:

- MJML also drops the components inside an HTML tag it doesn't know, such as a `<div>`. Here only the tag is left out,
  and the components stay.
- A component inside an HTML comment is rendered, while MJML leaves its tag as text.
- A `width` in percent is read as pixels, while MJML prints it as it is.
