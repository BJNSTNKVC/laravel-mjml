# Finding Mistakes

A misspelled attribute or a component in the wrong place doesn't stop an email from rendering. It only looks broken in
someone's inbox. The package checks every email while it renders and reports what it finds, as MJML does.

## What is checked

| Mistake                       | Example                                        |
|-------------------------------|------------------------------------------------|
| Attribute that doesn't exist  | `pading` on `<mj-section>`                     |
| Component in the wrong place  | `<mj-text>` directly in `<mj-section>`         |
| HTML tag that is left out     | `<p>` directly in `<mj-section>`               |
| Email without a body          | `<mjml>` without `<mj-body>`                   |
| Theme that doesn't exist      | `theme="wintr"` on `<mjml>`                    |
| Value its theme doesn't have  | `var(--theme-primry)` in an attribute          |
| Component outside of an email | `<mj-section>` sent without `<mjml>` around it |

The last one is found when Laravel sends the email. The others are found whenever it renders, previews and tests
included.

`<mj-all>` and `<mj-class>` take the attributes of every component, so theirs aren't checked, as in MJML. Neither is
a name in `mj-class` that no class has.

Values aren't checked, so `width="wide"` isn't reported. A misspelled component, such as `<mj-txt>`, is an error in
Blade itself.

With [MJML's own tags](writing-emails.md#tags) turned off, those without `x-` count as HTML tags that are left out.

## Reports

Each mistake comes with the view, the line and the component it is about:

```
The email has invalid markup:
Line 4 of resources/views/mail/welcome.blade.php (mj-section) — Attribute pading is illegal
Line 9 of resources/views/mail/partials/footer.blade.php (mj-text) — mj-text cannot be used inside mj-section, only inside: mj-attributes, mj-column, mj-hero
```

Those in files loaded with [`<mj-include>`](../src/Components/Include/docs/README.md) name that file and its line.

For a tag that is left out, that is the component around it. Emails rendered from a string and dynamic components have
no view to point to, so only the component is named.

## Strictness

Set how strict the package is with `MJML_VALIDATION` in `.env`:

| Level    | What happens                                                                 |
|----------|------------------------------------------------------------------------------|
| `soft`   | Mistakes are logged as a warning, and the email is sent anyway. The default. |
| `strict` | Mistakes throw an exception, so the email isn't sent.                        |
| `skip`   | Nothing is checked.                                                          |

A good setup is `strict` while building emails and in tests, and `soft` in production, where an email with a mistake is
better than none. For tests, set it in `phpunit.xml`:

```xml
<env name="MJML_VALIDATION" value="strict"/>
```

To change the default for the whole app, publish the configuration file:

```bash
php artisan vendor:publish --tag=mjml-config
```

## Handling mistakes

The exception is a `Bjnstnkvc\Mjml\Exceptions\InvalidMarkup`, with the mistakes in its `$problems`. Laravel wraps it in
a `ViewException` for every view it passes through, so call `getPrevious()` until you get to it. Each mistake has:

| Member       | Description                                                |
|--------------|------------------------------------------------------------|
| `$message`   | What is wrong.                                             |
| `$tag`       | Tag of the component it is about.                          |
| `$location`  | Line and path of the view, or an empty string without one. |
| `toString()` | All three in one line, as in the [report](#reports).       |

## Differences from MJML

- MJML also checks values, such as whether a `width` has a unit it knows.
- MJML doesn't check `<mjml>` itself. Here its attributes are checked too, and so is what goes directly inside it.
- MJML refuses an email without a body at every level. Here that follows the level like any other mistake.
- MJML has no [themes](theming.md), so it doesn't check those either.
- Components inside a text are checked here, while MJML takes them for text.
- A few attributes MJML accepts without documenting or using them count as unknown: `text-padding` on a section, and
  `background-color` and `vertical-align` on a text.
