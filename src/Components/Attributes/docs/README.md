# Attributes

The Attributes component sets defaults for the attributes of other components, so an email writes its font, colors and
spacing once instead of on every component. It has two components of its own: All, for every component, and Class, for
those with a name in common.

## Usage

Put it in the [Head](../../Head/docs/README.md), with the components to set defaults for in it:

```blade
<x-mjml lang="en">
    <x-mj-head>
        <x-mj-attributes>
            <x-mj-all font-family="Arial, sans-serif" />
            <x-mj-text color="#333333" font-size="16px" line-height="1.5" />
            <x-mj-class name="quiet" color="#999999" font-size="12px" />
        </x-mj-attributes>
    </x-mj-head>
    <x-mj-body>
        <x-mj-section>
            <x-mj-column>
                <x-mj-text>Hello John Doe!</x-mj-text>
                <x-mj-text mj-class="quiet">Lorem ipsum</x-mj-text>
            </x-mj-column>
        </x-mj-section>
    </x-mj-body>
</x-mjml>
```

The two texts render as if every attribute was written on them:

```html
<div style="font-family:Arial, sans-serif;font-size:16px;line-height:1.5;text-align:left;color:#333333;">Hello John Doe!</div>

<div style="font-family:Arial, sans-serif;font-size:12px;line-height:1.5;text-align:left;color:#999999;">Lorem ipsum</div>
```

The component itself leaves nothing in the email.

## Contents

| Component      | Sets defaults for                                       |
|----------------|---------------------------------------------------------|
| `<x-mj-all>`   | Every component in the body, and the body itself.       |
| `<x-mj-text>`  | Every component with that tag. Any other tag works too. |
| `<x-mj-class>` | Every component with its `name` in their `mj-class`.    |

They take any attribute, and components leave out the ones they don't have. Text and HTML in them are left out too.

`<x-mj-attributes>` itself has no attributes, and only `<x-mj-class>` has one of its own:

| Attribute | Default | Description                                  |
|-----------|---------|----------------------------------------------|
| `name`    | None    | Name to use in `mj-class`, in the same case. |

A class without a name does nothing.

## Every component

`<x-mj-all>` also reaches the [Body](../../Body/docs/README.md), [Sections](../../Section/docs/README.md) and
[Columns](../../Column/docs/README.md). That is what you want for a `font-family`, but a `padding` adds up, as each of
them takes it, and a `background-color` colors them all. Set those on a tag or a class instead.

## Classes

A component can have several classes, separated by spaces. When two set the same attribute, the last one listed in
`mj-class` counts, whichever comes first in the head:

```blade
<x-mj-attributes>
    <x-mj-class name="quiet" color="#999999" font-size="12px" />
    <x-mj-class name="large" font-size="24px" />
</x-mj-attributes>
```

```blade
<x-mj-text mj-class="quiet large">Gray, at 24 pixels</x-mj-text>
```

Only a `css-class` is different: those of all the classes are added together.

`mj-class` only chooses defaults and never ends up in the email. To style a component with CSS, give it a `css-class`.

## Components inside a class

A class can also hold defaults for the components inside the one that has it, by their tag:

```blade
<x-mj-attributes>
    <x-mj-class name="dark" background-color="#1d3557">
        <x-mj-text color="#ffffff" />
    </x-mj-class>
</x-mj-attributes>
```

```blade
<x-mj-section mj-class="dark">
    <x-mj-column>
        <x-mj-text>White on dark blue</x-mj-text>
    </x-mj-column>
</x-mj-section>
```

They reach components at any depth, up to the next one with an `mj-class` of its own, whose class takes over for what
is inside it. `<x-mj-all>` does nothing in a class.

## Which one counts

When the same attribute is set in several places, the last of these counts:

1. The default of the component.
2. `<x-mj-all>`.
3. The tag of the component, such as `<x-mj-text>`.
4. The classes in its `mj-class`.
5. Its tag inside a class of a component around it.
6. The attribute written on the component.

An empty attribute counts as written, so `css-class=""` turns off the default. One that is `null` doesn't.

An attribute for all sides and one for a single side are different attributes. With `padding-left` as a default, a
component that only sets `padding` keeps the default on its left.

## Sharing defaults between emails

Defaults can come from anywhere Blade can read, such as the configuration of the app, and a layout can set them for
every email:

```blade
{{-- resources/views/components/mail/layout.blade.php --}}
<x-mjml lang="en">
    <x-mj-head>
        <x-mj-attributes>
            <x-mj-all font-family="Arial, sans-serif" />
            <x-mj-text :color="config('mail.colors.text')" />
        </x-mj-attributes>
        {{ $head ?? '' }}
    </x-mj-head>
    <x-mj-body>
        {{ $slot }}
    </x-mj-body>
</x-mjml>
```

An email then adds its own in a second `<x-mj-attributes>`. The two are put together, and where both set the same
attribute for the same tag or class, the later one counts:

```blade
<x-mail.layout>
    <x-slot:head>
        <x-mj-attributes>
            <x-mj-text font-size="18px" />
        </x-mj-attributes>
    </x-slot:head>
    ...
</x-mail.layout>
```

## Differences from MJML

The defaults are applied as by MJML 5.4, and components in the head don't take them there either. The one exception is
the `position` of a [Raw](../../Raw/docs/README.md) component, which can have a default here.
