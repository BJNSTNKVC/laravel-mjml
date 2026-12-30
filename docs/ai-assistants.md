# AI Assistants

AI coding assistants know MJML, but not that this package renders it in Blade. Left to guess, they install Node or make
up attributes. The package comes with guidelines that tell them how to write emails with it.

## Laravel Boost

[Laravel Boost](https://laravel.com/docs/boost) gives the guidelines of installed packages to assistants such as Claude
Code, Cursor and GitHub Copilot. Install it if the app doesn't have it yet:

```bash
composer require laravel/boost --dev
```

Then run its installer, and pick `bjnstnkvc/mjml` when it asks which packages to use:

```bash
php artisan boost:install
```

If Boost was there before this package, let it look for new packages:

```bash
php artisan boost:update --discover
```

Run `php artisan boost:update` after updating the package, so assistants get the guidelines of the new version.

## What assistants get

| Part                     | Contents                                                              | When it is read             |
|--------------------------|-----------------------------------------------------------------------|-----------------------------|
| Guidelines               | The rules that matter most, and one short email.                      | In every session            |
| `mjml-development` skill | Every component with its attributes, themes, sending and testing.     | When they work on an email  |

## Without Boost

Both are Markdown files in the package. Point any other assistant to the skill, in the file it reads its instructions
from:

```
vendor/bjnstnkvc/mjml/resources/boost/skills/mjml-development/SKILL.md
```

## Your own rules

Assistants take your colors and font from the [theme](theming.md) of the app, so set those first. To add other rules,
such as the layout every email uses, put them in a file in `.ai/guidelines`, which Boost adds to the rest.
