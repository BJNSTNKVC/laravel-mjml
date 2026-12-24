# HTML Attributes

The HTML Attributes component adds attributes to any element of the finished email. Use it for the ones components have
no setting for, such as those an email editor, analytics or a test looks for.

## Usage

Put it in the [Head](../../Head/docs/README.md), with a selector for the elements and the attributes to add to them:

```blade
<x-mjml lang="en">
    <x-mj-head>
        <x-mj-html-attributes>
            <x-mj-selector path=".greeting div">
                <x-mj-html-attribute name="data-id">42</x-mj-html-attribute>
            </x-mj-selector>
        </x-mj-html-attributes>
    </x-mj-head>
    <x-mj-body>
        <x-mj-section>
            <x-mj-column>
                <x-mj-text css-class="greeting">Hello John Doe!</x-mj-text>
            </x-mj-column>
        </x-mj-section>
    </x-mj-body>
</x-mjml>
```

The text renders with the attribute, here without its styles:

```html
<td class="greeting">
    <div data-id="42">Hello John Doe!</div>
</td>
```

The component itself leaves nothing in the email.

## Contents

| Component               | Description                                                 |
|-------------------------|-------------------------------------------------------------|
| `<x-mj-selector>`       | Elements to add attributes to.                              |
| `<x-mj-html-attribute>` | Attribute to add, with its value in it. Goes in a selector. |

There can be any number of both. Anything else in `<x-mj-html-attributes>` or `<x-mj-selector>` is left out.

## Attributes

`<x-mj-html-attributes>` has none. The other two have one each:

| Component               | Attribute | Default | Description                   |
|-------------------------|-----------|---------|-------------------------------|
| `<x-mj-selector>`       | `path`    | None    | CSS selector of the elements. |
| `<x-mj-html-attribute>` | `name`    | None    | Name of the attribute to add. |

A selector without a `path` does nothing, and neither does an attribute without a `name` or with one HTML doesn't allow,
such as a name with a space in it.

## Selectors

Selectors match the HTML of the email, not the components it was written with. Components put their `css-class` on their
outermost tag, or on the cell around them, so start from there and look at the rendered email for the tags inside it.

They reach everything from the `<body>` tag inwards, but not the `<head>` or the tables only classic Outlook reads.

Most CSS selectors work. These don't match anything, even though browsers know most of them:

- States, such as `:hover` and `:required`.
- `:has()`.
- `:not()` around a selector with a space, `>`, `+` or `~` in it, such as `:not(.one .two)`. Write
  `:not(:is(.one .two))` instead.
- `:not()` inside another `:not()`.
- `:first-of-type`, `:last-of-type`, `:nth-of-type()` and `:nth-last-of-type()` without the name of a tag, such as
  `.one:first-of-type`. `p.one:first-of-type` works.
- `:nth-child()` and `:nth-last-child()` with `of`, such as `:nth-child(2 of .one)`.
- Attribute values in upper or lower case alike, such as `[title="one" i]`.
- `:any-link` and `:dir()`. `:link` works.
- Selectors with a mistake in them.

In a list with commas, one of these can keep the others from matching too, so give it an `<x-mj-selector>` of its own.
Nothing warns about a selector that matches no element.

## Values

The value is the text in `<x-mj-html-attribute>`, without the spaces around it. An empty one adds the attribute with an
empty value. Values are escaped, so they can hold anything Blade can print, JSON included:

```blade
<x-mj-selector path=".order">
    <x-mj-html-attribute name="data-order">{{ json_encode(['id' => $order->id]) }}</x-mj-html-attribute>
</x-mj-selector>
```

```html
<td class="order" data-order="{&quot;id&quot;:42}">
```

## Attributes an element already has

A value replaces the one the element has, and isn't added to it. That includes `class` and `style`, where components
write their own attributes. To add to those, use a `css-class` or the [Style](../../Style/docs/README.md) component.

## More than one

An email can have any number of these components, so one can add to those of its layout. When several selectors set the
same attribute of an element, the last of them counts.

Selectors with the same `path` are read as a single one, in the place of the first. One that repeats an earlier `path`
therefore doesn't replace what a selector between the two has set.

Each attribute is there for whatever comes after it, so a later selector can look for it, and so can the CSS of a
[Style](../../Style/docs/README.md) component with `inline`.

## Differences from MJML

The attributes are added as by MJML 5.4, with these exceptions:

- MJML reads the email as XML when it adds attributes. That closes tags without an end, such as `<br>` and `<p>`, in the
  wrong place and shortens empty ones to `<p/>`. Here the rest of the email stays as it is.
- MJML tells upper and lower case apart, so `p` doesn't match `<P>`. Here it does, as in browsers.
- MJML also knows most of the [selectors that match nothing here](#selectors), such as `:has()` and `:not(.one .two)`,
  and a few of jQuery, such as `:first` and `:eq()`.
- MJML refuses an email with a mistake in a selector, or with nothing in `<mj-html-attributes>` or `<mj-selector>`. Here
  they do nothing.
- MJML leaves out HTML in a value. Here it is part of the value.
