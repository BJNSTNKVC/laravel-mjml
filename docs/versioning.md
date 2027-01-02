# Versioning

The package follows [semantic versioning](https://semver.org). What apps can rely on is listed here, and none of it is
renamed, removed or made to work differently before version 2. Everything else is internal, and can change in any
version.

## What apps can rely on

| Part                                                     | What stays the same                                                                                          |
|----------------------------------------------------------|--------------------------------------------------------------------------------------------------------------|
| [Components](../README.md#components)                    | Their tags, with and without `x-`, which ones go in which, and their attributes with the defaults.           |
| [Themes](theming.md)                                     | `var(--theme-<name>)`, and the values of the default theme: `primary`, `accent`, `text` and `font`.          |
| Configuration                                            | The options in `config/mjml.php`, and `MJML_TAGS`, `MJML_VALIDATION` and `MJML_THEME` in `.env`.             |
| Commands                                                 | `mjml:convert` and `mjml:template` with their arguments and options, and the names of the templates.         |
| Files to publish                                         | The `mjml-config` and `mjml-assets` tags, and the paths of the icons, as emails sent before still load them. |
| CSS classes                                              | Those the docs name, such as `mj-full-width-mobile`. MJML has the same ones.                                 |
| [`InvalidMarkup`](finding-mistakes.md#handling-mistakes) | The exception of the `strict` level, with the mistakes it holds.                                             |

## Classes

Emails are written with tags, so most apps never use a class of the package. These are the only ones that stay the same:

| Class                                     | Use                                                                         |
|-------------------------------------------|-----------------------------------------------------------------------------|
| `Bjnstnkvc\Mjml\Exceptions\InvalidMarkup` | Catching it, and reading its `$problems`.                                   |
| `Bjnstnkvc\Mjml\Validation\Problem`       | Reading `$message`, `$tag` and `$location`, or all three with `toString()`. |
| `Bjnstnkvc\Mjml\MjmlServiceProvider`      | Registering the package by hand, in apps that don't discover packages.      |

Nothing stops an app from extending one of the others, such as the class of a component, but what it builds on them may
need changes after an update. [Components of your own](writing-emails.md#components-of-your-own) written as Blade views
only use tags, so they keep working.

## What can change

- The HTML an email becomes, to follow MJML or to fix it for an email client. Test for the text of an email, not for
  its markup.
- The package's own views, also in apps that override them.
- The design and texts of the templates. Emails already copied into an app stay as they are.
- The wording of mistakes, in the log and in the output of the commands.
- What counts as a mistake. A new version may find some that went unnoticed before, which the `strict` level throws.
