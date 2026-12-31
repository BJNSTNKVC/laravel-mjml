# Contributing

## Local development

Everything needed to work on the package runs in Docker. Start the containers with:

```bash
docker compose up -d
```

Include the browser used by browser tests with:

```bash
docker compose --profile browser up -d
```

Watch the browser live through noVNC on http://localhost:7900, or on the `SELENIUM_VNC_PORT` set in `.env`.

Open a shell in the PHP container with:

```bash
docker compose exec php sh
```

Install the PHP dependencies with:

```bash
docker compose exec php composer install
```

Once they are installed, the PHP container serves a Testbench app on http://localhost:8000, or on the `APP_PORT` set
in `.env`. Preview emails there while building them, in a playground of your own kept in `workbench/` and set up in a
`testbench.yaml` that takes the place of the committed `testbench.yaml.dist`. Git ignores both, so the playground stays
local.

To use other ports, or a user ID other than `1000`, copy `.env.example` to `.env` and change the values there.

Stop the containers with:

```bash
docker compose --profile browser --profile coverage --profile node down
```

## Checks

Fix the code style with:

```bash
docker compose exec php composer format
```

Check the code style, refactorings and static analysis with:

```bash
docker compose exec php composer check
```

Apply the refactorings it suggests with:

```bash
docker compose exec php composer refactor
```

Run the tests, the tests with coverage, or the browser tests with:

```bash
docker compose exec php composer test
```

```bash
docker compose --profile coverage run --rm coverage composer test:coverage
```

```bash
docker compose exec php composer test:browser
```

The tests with coverage fail unless every line in `src` is covered. Browse the report in `build/coverage/index.html` to
see what is missing.

In the `test:coverage` script, don't use Testbench's own `--coverage` option. It saves the name of every test that ran a
line, which takes more memory than the container has. `tests/Scripts/coverage.php` reads a smaller report instead.

In the `analyse` script, keep the command that links the `vendor` folder into Testbench's app in front of Larastan. On a
fresh install that link is missing, and Larastan's parallel processes would each create it and crash one another.

Browser tests need the browser container running.

## Folders

The folder of a class in `src` tells what kind of class it is:

| Folder       | Classes                                                                                |
|--------------|----------------------------------------------------------------------------------------|
| `Components` | The components, each in a [folder of its own](#components).                            |
| `Concerns`   | Traits that components share.                                                          |
| `Console`    | Artisan commands, and what they need.                                                  |
| `Converter`  | Everything that reads MJML files, to include them or to turn them into Blade emails.   |
| `Css`        | Everything that reads CSS, finds elements by selector and changes them.                |
| `Enums`      | Enums used all over the package.                                                       |
| `Exceptions` | Exceptions the package throws.                                                         |
| `Helpers`    | Classes with only static methods, which hold no value.                                 |
| `Templates`  | The ready-made emails, each in a [folder of its own](#templates).                      |
| `Validation` | Everything that finds mistakes in an email.                                            |
| `Values`     | Value objects, which hold a value and return a new one instead of changing it.         |
| `View`       | The classes components extend, and those that find them, fill them in and render them. |

Enums that belong to one part of the package go in an `Enums` folder in there, such as `Css/Selectors/Enums` and
`Validation/Enums`, and value objects in a `Values` folder, such as `Converter/Values`. Keep interfaces and abstract
classes apart from the classes that build on them, as in `Converter/Translation/Contracts`. Outside of components and
templates, tests go in the same folder as the class, under `tests/Unit` or `tests/Feature`. Scripts for development go
in `tests/Scripts`, and follow the same code style as the PHP code.

## Methods

The members of a class always come in the same order, components and all other classes alike. Leave out the steps that a
class has nothing for:

1. Traits, enum cases, constants and properties.
2. The constructor, then the static methods that create the class, such as `parse()`.
3. In components, `render()` and then `toHtml()`.
4. Public methods that override one of the class it extends, or that an interface requires, in the order they have there.
5. Its own public methods.
6. Protected methods, again with those that override one first.
7. Private methods.

Within each step, methods about the same thing sit together. A private method goes below the one that calls it, or below
the others on its subject when several do. A new method therefore goes next to those it belongs with, not at the end:

```php
class Example extends BodyComponent
{
    public function __construct(...)

    public function render(): View

    public function innerWidth(): float
    public function headStyle(string $breakpoint): string

    public function contentWidth(): int

    private function background(): array
    private function position(): BackgroundPosition

    private function linkClass(): ?string
}
```

The blank lines only show the steps and subjects here. Classes have no comments that name them.

Tests of methods follow the same order, after those of the attributes.

A method that overrides another, or that an interface or abstract class requires, repeats the description of that method,
so nobody has to open another file to learn what it does. Describe it in its own words only when it does something more
specific. The `mail()` and `template()` methods of browser tests go without a description.

Add `#[Override]` only to methods that replace one with a body. Without it, such a method would silently stop being called
once the other is renamed. PHP already fails when a required method is missing, so those go without the attribute:

```php
readonly class End extends Statement
{
    /**
     * Write the statement in Blade.
     */
    public function toBlade(): string

    /**
     * Whether contents of a block come before it.
     */
    #[Override]
    public function closes(): bool
}
```

## Global helpers

Code and tests do without Laravel's global helpers, such as `app()`, `asset()` and `response()`. Many of them only exist
in the full framework, and they hide what a class depends on. Use the first of these that fits:

1. Create the object, as `IconController` does with `new BinaryFileResponse()`.
2. Inject it, or use `$this->app` while the service provider boots.
3. Call the facade: `App::make()`, `App::basePath()` or `URL::asset()`.

Components can't have anything injected, as the parameters of their constructor are their attributes. `env()` in the
config, and `blank()` and `filled()`, which only look at the value they are given, are fine.

## Strings and arrays

Code and tests use Laravel's `Str` and `Arr` helpers wherever one does the same as a function of PHP. Two or more steps in
a row are chained on `Str::of()` or a collection, so they read in the order they happen:

```php
return Str::of($value)
    ->replaceMatches('~[ \t\r\n\f]+~', ' ')
    ->trim(' ')
    ->toString();
```

Some of the helpers do more than the function they look like:

- `Str::trim()` also removes non-breaking and invisible spaces. Pass it `Html::SPACES` for contents and CSS, where those
  have to stay. `Str::squish()` can't keep them, so use `Str::replaceMatches()` instead.
- `Str::lower()` also changes accented letters, which CSS never does when it ignores the case of a value.
- `Str::length()`, `Str::substr()` and `Str::substrCount()` count characters, while the offsets of `preg_match()` are bytes.

Functions without a helper stay, such as `in_array()` and `preg_match()` with several groups. So does
`preg_replace_callback()`, as Larastan can't tell what `Str::replaceMatches()` passes to its callback.

Only use helpers that exist in Laravel 12.0, the oldest version the package supports.

## Opposites

Conditions say what they mean, without a `!` the reader has to turn around. A check that is needed the other way around
gets a method for that too, right below it, such as `rejects()` next to `accepts()`:

```php
public static function rejects(string $name): bool
{
    return ! self::accepts($name);
}
```

The same goes for Laravel's own checks, where `Str::doesntContain()` is the opposite of `Str::contains()`. An
`instanceof` keeps its `!`, as Larastan only narrows a type when it sees one, and so do functions of PHP.

## Components

Everything about a component lives in its own folder in `src/Components`, named after its tag without `mj-`. Child tags
share the folder of their parent, so `<mj-social>` and `<mj-social-element>` look like this:

```
src/Components/Social
├── docs
│   └── README.md
├── Enums
│   └── Network.php
├── Http
│   └── IconController.php
├── resources
│   ├── images
│   └── views
│       ├── social.blade.php
│       ├── social-element.blade.php
│       ├── social-icon.blade.php
│       └── social-text.blade.php
├── Tests
│   ├── Browser
│   ├── Feature
│   ├── Fixtures
│   └── Unit
└── View/Components
    ├── Social.php
    └── SocialElement.php
```

Nothing has to be registered by hand. The package finds the classes and names each tag after its class, so
`SocialElement` becomes `<mj-social-element>`. Names that already start with `Mj` don't get `mj-` again: `Mjml`
becomes `<mjml>`, and `MjClass` and `MjInclude` become `<mj-class>` and `<mj-include>`, as PHP reserves the names `Class`
and `Include`. Views are loaded as `mjml::social-element`, and the test suites pick up the tests. Only the list in the
[README](README.md#components) needs a row for it.

Images that emails load go in `resources/images`. The service provider publishes the icons of `<mj-social>`,
`<mj-accordion>` and `<mj-carousel>` to the public folder of the app, and `routes/mjml.php` serves them until then.

Blade only knows components that start with `x-`, so `Bjnstnkvc\Mjml\Helpers\Tags` adds it to MJML's own tags before a
view is compiled. Both kinds are the same component from there on, and tests can use either.

### Classes

Component classes are all written the same way, with their methods in [the usual order](#methods):

- A constructor with nothing but promoted parameters has a body with only `//` in it.
- `render()` returns `$this->view()`, with one line for each value passed to the view.
- Values that take a condition or several calls get a variable of their own above the array.
- Entries that don't always apply are `null` when they don't, and are filtered out afterwards.
- Units, sides, directions and background positions are compared as the enums in `src/Enums`, never as strings.

```php
public function render(): View
{
    $linkClass = filled($this->href) ? 'mj-link' : null;

    $class = Collection::make([$linkClass, $this->cssClass])
        ->filter()
        ->implode(' ');

    return $this->view('mjml::example', [
        'class' => $class,
    ]);
}
```

Which class a component extends, both in `Bjnstnkvc\Mjml\View`, depends on where it goes:

| Class           | Components                | What it means for them                                                |
|-----------------|---------------------------|-----------------------------------------------------------------------|
| `BodyComponent` | Those that take up space  | They render a view and can use everything under [Sizes](#sizes).      |
| `HeadComponent` | Those that only hold data | They render nothing and have no width, padding or styles for Outlook. |

Both extend `Component`, which has what every component needs: its attributes, its contents and its place in the email.
Only `<mjml>` and `<mj-head>` extend that one directly. `<mj-raw>` is a `BodyComponent`, though it can go in the
head too.

A `HeadComponent` needs neither a view nor a `render()`. `<mjml>` and the other components read what it holds instead.
`content()` returns what is written inside one:

```php
class Title extends HeadComponent
{
    public function text(): string
    {
        $content = $this->content();

        return Attributes::decode($content);
    }
}
```

One that does have markup adds a view and overrides `render()` like any other component. `<mj-preview>` does, and also
returns nothing from `toHtml()`, as its markup goes in the body.

### Sizes

Blade renders the inside of a component before the component itself, so a column can't ask how many columns there are, or
an image how wide its column is. Every component therefore puts a placeholder in the email instead. Once all of
`<mjml>` is known, the views are rendered from the outside in, and each `BodyComponent` can use:

| Member             | Description                                                                              |
|--------------------|------------------------------------------------------------------------------------------|
| `containerWidth()` | Width the parent leaves for the component, in pixels. 600 when nothing sets one.         |
| `innerWidth()`     | Width left for its children. Override it in components that set a width or have padding. |
| `siblings()`       | Number of components sharing the parent, without raw ones and those of the head.         |
| `$parent`          | Component it is in, or `null`.                                                           |
| `$children`        | Components directly inside it, also available in the view.                               |
| `child('mj-head')` | First of those with a tag, or `null`.                                                    |
| `$index`           | Position among the parent's contents from 0, counting raw components and HTML comments.  |
| `$total`           | Number of the parent's contents, counted the same way.                                   |

A column, for example, divides the width of its section:

```php
public function innerWidth(): float
{
    return $this->containerWidth() / $this->siblings();
}
```

Components that change on wider screens override `mediaQueries()`, which returns the rules by class, along with
`parent::mediaQueries()` for those of the children. `<mjml>` collects them from the body and puts them in the head.

Components with styles of their own for the head, such as those for phones, override `headStyle()`, which `<mjml>`
adds once for each tag, or `componentHeadStyle()`, which it adds for each component. Both receive the breakpoint, from
which columns sit side by side, and return `null` when there is nothing to add. As in MJML, the styles of components
come before those of tags. `Bjnstnkvc\Mjml\Helpers\Breakpoint::lower()` turns the breakpoint into the widest phone
screen, `479px` for `480px`:

```php
public function headStyle(string $breakpoint): string
{
    $lower = Breakpoint::lower($breakpoint);

    return "@media only screen and (max-width:{$lower}) { table.mj-full-width-mobile { width: 100% !important; } }";
}
```

Components with a padding or border can ask how much room those take. The sizes are read from the component's own
attributes the way MJML reads them, so `padding-left` wins over `padding`:

| Member                    | Description                                                             |
|---------------------------|-------------------------------------------------------------------------|
| `boxWidth()`              | `containerWidth()` without the left and right padding and border.       |
| `spacing()`               | Left and right padding and border together.                             |
| `paddingSize(Side::Left)` | Padding on one side. Pass `'inner-padding'` second to read another one. |
| `borderSize(Side::Left)`  | Border on one side. Pass `'inner-border'` second to read another one.   |

The sizes and positions components calculate with are value objects in `Bjnstnkvc\Mjml\Values`:

| Class                | Description                                                                   |
|----------------------|-------------------------------------------------------------------------------|
| `Size`               | Number and unit of a size, such as a `width`. Converts, rounds and writes it. |
| `Sides`              | Four sides of a padding in one unit, written as MJML does.                    |
| `Gutter`             | Width, padding and class a column gets from the gutter of its section.        |
| `BackgroundPosition` | Horizontal and vertical position of a background image, also in percent.      |

`Bjnstnkvc\Mjml\Helpers\Number` reads, rounds and writes numbers as JavaScript does.

Use these in `render()`, in the view or in methods called from it. They aren't known in the constructor yet.

`{{ $slot }}` renders the children where they were written, along with any markup between them. To put markup around
each child, loop over `$slot->parts()`, which also has the markup between them as an `HtmlString`. Print a part as it is
when `$slot->leavesAsIs($part)`, and only put markup around the others. It is `true` for everything but a `BodyComponent`
whose `isRaw()` is `false`, so also for components of the head someone put in the wrong place, which are reported but must
not break the email.

Components that only take other components use the `Bjnstnkvc\Mjml\Concerns\LeavesOutText` trait. It drops the text
and tags written directly inside them and keeps HTML comments, as MJML does.

Two kinds of components override one more method. `isRoot()` returns `true` for the one an email starts with, and
`isRaw()` for those that take no part in sharing the width.

A section puts each child in a table cell for classic Outlook. Override `outlookStyles()` in components that go directly
in one to style that cell. `outlookClass()` returns the component's `css-class` with `-outlook` after each class.

Write the markup for classic Outlook in `<!--[if mso | IE]>` comments, formatted like the rest of the view. `<mjml>`
removes the spaces between their tags and joins neighbouring ones, as MJML does, so closing one comment and opening the
next leaves nothing behind.

Format views for reading, as their indentation never reaches an inbox. `<mjml>` passes the finished email through
`Bjnstnkvc\Mjml\Helpers\Html::minify()`, which reduces the spaces in the markup and in inline styles and leaves out an
empty `class` or `style`. Tests that look for an inline style therefore expect `font-size:0px;padding:5px;`.

CSS from `<mj-style inline="inline">` is put on the elements it matches by `Bjnstnkvc\Mjml\Css\Inliner`, once the
whole email has rendered, so components have nothing to do for it. It follows the rules of the inliner MJML uses and
leaves every tag that no selector matches as it was.

Attributes from `<mj-html-attributes>` are added to the finished body through `Bjnstnkvc\Mjml\Css\Document`, before
its fonts are collected and any CSS is put on elements. Components have nothing to do for these either.

Without `<mjml>` around them, components render only their placeholder, so tests always render a whole email.

### Attributes

The attributes of a component are the parameters of its constructor, named and defaulted as in MJML, so `padding-left`
is `$paddingLeft`:

```php
/**
 * Create a new component instance.
 *
 * @param  string  $color  Color of the text.
 * @param  string|null  $paddingLeft  Space left of the text.
 */
public function __construct(
    public readonly string $color = '#000000',
    public readonly ?string $paddingLeft = null,
) {
    //
}
```

Make every parameter a string, and `null` by default when MJML has no default. They arrive the way MJML reads them:

- Short colors are written out, so `#abc` becomes `#aabbcc`. Write defaults out yourself.
- `true` and `false` become `'true'` and `'false'`.
- `null` counts as not written, while an empty string is a value.
- Entities are decoded, so print attributes with `{{ }}`, never with `{!! !!}`.

In views, `{{ $styles(['color' => $color]) }}` writes inline styles and leaves out those that are `null`.

An email can set defaults in `<mj-attributes>`. They are filled in before the views are rendered, so components have
nothing to do for it. When several set the same attribute, the last of these wins:

1. The default of the parameter.
2. `<mj-all>`.
3. `childAttributes()` of the component it is directly in, by parameter. `<mj-social>` passes on its colors this way.
4. The component's tag, such as `<mj-text>`.
5. `<mj-class>` for each name in its `mj-class`, in the order they are listed there.
6. Its tag inside the `<mj-class>` of the closest component around it that has an `mj-class`.
7. The attribute a component of the app passes on to it.
8. The attribute written on the component itself.

The [theme](docs/theming.md) of the email sets defaults for steps 2, 4, 5 and 6 as well. `Bjnstnkvc\Mjml\View\Defaults`
puts those below the email's own. `Bjnstnkvc\Mjml\View\Theme` then replaces each `var(--theme-<name>)` in attributes and
contents, so components only ever see the value itself.

To fill them in, the component is created again with `resolve()`. Do the same in code and tests, as attributes passed to
`new` would be lost.

### Validation

`<mjml>` checks the whole email before it renders, so components have nothing to do for it. An attribute is known when
it is a parameter of the constructor. Which components go where is in `Bjnstnkvc\Mjml\Validation\Nesting`, which already
lists every component of MJML.

## Reading MJML files

`Bjnstnkvc\Mjml\Converter\Parsing\Parser::parse()` reads the contents of an MJML file without Node.js or an XML parser,
as these files are rarely valid XML. It returns a `Document`, on which `email()` gives the `<mjml>` element. `$nodes`
has everything outside of it too, which is what a partial without `<mjml>` consists of, and `isPartial()` tells whether
a file is one. A file is made of these nodes, in `Converter/Nodes`, which all know the `$line` they start on:

| Class     | Description                                                                              |
|-----------|------------------------------------------------------------------------------------------|
| `Element` | Tag with `$attributes`, and either `$children` or, in tags like `<mj-text>`, `$html`.    |
| `Text`    | Text directly inside a tag that takes components.                                        |
| `Comment` | HTML comment outside of any `$html`.                                                     |

Attributes, texts and HTML are kept as written, entities and placeholders included. Tags are read as MJML reads them.

MJML hardly says anything about broken markup, not even in strict mode, and leaves out what it can't make sense of. The
parser reports such mistakes, and throws when it would have to leave out part of the email:

| Mistake                                                | MJML                    | Package                    |
|--------------------------------------------------------|-------------------------|----------------------------|
| Text without a closing tag, or with one in other case  | Leaves out its contents | Keeps them, and reports it |
| Component that is never closed                         | Reads on                | Reads on, and reports it   |
| Closing tag without an opening one                     | Skips it                | Skips it, and reports it   |
| Quote in the name of an attribute                      | Unknown attribute       | Keeps it, and reports it   |
| Attribute with a name Blade can't read, such as `:src` | Unknown attribute       | Keeps it, and reports it   |
| Tag that never ends, mostly because a quote is missing | Leaves out the rest     | Throws `InvalidMjml`       |
| File in another encoding than UTF-8                    | Replaces characters     | Throws `InvalidMjml`       |
| File without `<mjml>`, or with tags outside of it      | Throws, mostly          | `email()` throws too       |

The reported ones are in `$problems` of the `Document`, as the `Problem` objects validation uses, with their line. HTML
inside tags like `<mj-text>` isn't checked, as MJML doesn't change that either.

## Including files

`<mj-include>` loads its file while Blade renders the view, in five steps:

1. `View\Loader` reads the file and those it includes, and stops when one is missing or includes itself.
2. `View\Filler` fills in the variables that are in `:data`. It does so in each file once, before the files are put
   together, so a value that looks like a variable stays as it is.
3. `View\Linker` puts everything in a file where MJML puts it: in place of the include, in the head, or at the end of
   the head for CSS. The order matters, as later defaults and styles win over earlier ones.
4. `View\Builder` turns the nodes into components, as a compiled view does. Nothing goes through Blade, so text that
   looks like Blade never runs.
5. `View\Includes` moves what belongs in the head there, once the whole email is known. Until then, a placeholder of the
   include keeps it.

## Writing Blade emails

`Bjnstnkvc\Mjml\Converter\Writing\Writer::write()` turns a `Translation` into the contents of a Blade view, and the
`mjml:convert` command saves it. The email has to render exactly as MJML renders the file, so the writer takes care of
what Blade would read differently:

| In the MJML file                           | In the Blade email                                            |
|--------------------------------------------|---------------------------------------------------------------|
| Attribute without a value                  | `inline=""`, as Blade makes `inline` alone `true`             |
| Attribute with a name Blade can't read     | Left out, as `:src` would run its value as PHP                |
| Placeholder with only a variable           | `{{ $name }}`, or `data_get()` for a path such as `order.id`  |
| Other placeholder in HTML                  | `@{{#if vip}}`, as Blade would run it as PHP                  |
| Other one in a component's attribute       | `&#123;{#if vip}}`, as Blade compiles those values twice      |
| Directive or PHP tag in HTML               | `{!! '@' !!}if`, which prints the character that starts it    |
| Directive or PHP tag in an attribute       | An entity for that character, as components decode those      |
| Backslash in an attribute                  | `&#92;`, as Blade would end the value too late                |
| Comment with components in it              | Blade comment, as the components would take part in the email |
| Comment outside of `<mjml>`                | Blade comment, as it would come before the document           |
| Component in HTML, such as in `<mj-text>`  | `@verbatim` around the HTML, as MJML leaves such tags as text |
| Any component, with `mjml.tags` turned off | The same with `x-` in front                                   |

`Escaper` takes care of placeholders, directives and PHP: apart from what was [translated](#translating-expressions),
nothing in a file may ever run. It asks Blade which directives there are, those of the app included. `Printer` passes
everything around the translated expressions through `Escaper::text()`, or through `Escaper::value()` and
`Escaper::string()` for the attributes of a component, so let it print all that comes from a file.

Lines are indented by their depth, and an opening tag longer than 120 characters gets a line for each attribute. HTML
moves along as a block, unless it has a `<pre>` or `white-space` in it. A test converts the fixtures of all components
and compares how they render before and after, so new components are covered on their own.

## Converting files

`Bjnstnkvc\Mjml\Converter\Converter::convert()` takes the files to convert, reads those they include and returns a
`Conversion` for each, with the contents of the email or the reason it failed. It writes nothing, so the command decides
what is overwritten. The value objects it works with are in `Converter/Values`.

An email takes the same steps with and without a template language:

1. `Script` puts a mark in place of every expression, so quotes and tags in one never confuse the parser.
2. `Parser` reads the marked file, and `Checker` looks for mistakes in it.
3. `Translator` finds the blocks, and asks the language for a `Statement` for each expression, in the `Scope` of the
   blocks around it. Whatever gets none, or is in a block that gets none, stays as text.
4. `Writer` writes the email, and `Printer` its statements: as directives, or as an inline `?:` in the attributes of a
   component, where Blade runs no directives.

Files that others include stay as they are, and `Source::pathFrom()` leads each `<mj-include>` to its file from the
folder of the new view. The converter reads them to report mistakes and what Blade would have to fill in, and to learn
which variables they need. Emails load these files as they are, so the converter parses them without marks, just as
`View\Loader` does, and a file that would fail there fails here too. `Element::withData()` keeps their variables on the
`<mj-include>`, each with the PHP expression for its value, and the writer turns them into its `:data`. A file needs the
variables of the files it includes too, so `Converter::variables()` has to look at everything that `View\Filler` fills in.
Names that mean something else in the language of the file are left out, as `View\Filler` knows no languages.

`Checker` finds what an email would lose without anyone noticing: unknown attributes and components, HTML tags among
components, and components in the wrong place. It looks at the nodes of the file, so nothing has to render and every
mistake has its line. Its rules and texts are those of [validation](#validation), in `Validation\Nesting` and
`Validation\Message`, so the command and the log never disagree. A test compares it with the warnings of MJML itself.

Blade reads any tag that starts with `x-` or `x:` as a component of the app, and an email with one it doesn't know can't
render. `Document::withoutBlade()` takes these out of an email before anything is translated or written, and keeps what
is inside them. Included files keep theirs, as Blade never compiles those.

### Translating expressions

The classes for the expressions in a file are in `Converter/Translation`, and the folders below are inside it.

A template language is a class in `Syntaxes` that implements `Contracts\Syntax`, and nothing else has to change to add
one. `Variables` is there for files without a language, so `Console\SyntaxFinder` doesn't list it. It only knows what
`Variable` accepts, which leaves out names that PHP and Laravel use themselves.

| Method        | Description                                                                                        |
|---------------|----------------------------------------------------------------------------------------------------|
| `name()`      | Name for people, such as `Handlebars`.                                                             |
| `pattern()`   | Regular expression that finds every expression with its delimiters, comments included.             |
| `role()`      | Whether an expression opens, continues or closes a block, assigns a value, or stands alone.         |
| `translate()` | The `Statement` an expression becomes, or `null` when it isn't supported.                          |

These are the statements, in `Statements`:

| Class        | Description                                                                                    |
|--------------|------------------------------------------------------------------------------------------------|
| `Output`     | Prints a value, escaped unless it is HTML.                                                     |
| `Condition`  | Starts an `@if`. `when()` takes one of the checks in `Enums/Check` and the value to check.     |
| `Loop`       | Starts a `@foreach`. `over()` names the item, and `entered()` makes names refer to it as well. |
| `Otherwise`  | Starts another part of a block, with or without a condition.                                   |
| `Assignment` | Gives a value a name with `@php`. `to()` takes the name, the value and the scope.              |
| `Note`       | Comment for those who edit the view.                                                           |
| `Literal`    | Text that the language itself keeps from running.                                              |

Never write a value as PHP by hand. Ask the `Scope` for a `Reference` with `find()`, `read()` or `shared()`, and follow
a path with `get()`, after `Reference::accepts()` has checked its keys. The scope knows which names belong to a loop or
an assignment, and `Branches` works out what is left of those after a condition. `Needs` lists the variables of the
references an email ends up with. `Tests\Support\Percent` is a small example, with `{% %}` and loops that name their
items.

For anything that is calculated, build a `Formula` from those references. It has a method for each kind, such as
`operation()`, `choice()`, `call()` and `text()`, and takes care of brackets, of variables a view may lack, and of
texts with characters Blade would read. Its `Kind` tells whether a value can be printed or calculated with. Checks that
PHP does differently, such as whether two values are the same, are methods of `Helpers\Value`.

A language with `{{ }}`, `{% %}` and `{# #}`, such as Jinja, extends `Contracts\TagSyntax`. It finds the expressions and
translates the tags, and leaves these to the language:

| Method         | Description                                                                                         |
|----------------|-----------------------------------------------------------------------------------------------------|
| Constructor    | Names of its tags, the signs that take away the spaces next to one, and the `Check` for conditions. |
| `expression()` | The reader of an expression, which extends `Contracts\Expression`.                                  |
| `loop()`       | The `Loop` that a `{% for %}` becomes. Its `Reach` tells where the values it assigns end.           |
| `output()`     | The `Statement` that a `{{ }}` becomes.                                                             |

`Expressions\Tokens` splits an expression into its tokens. The classes next to it turn those into formulas. Each language
has one for its expressions, such as `JinjaExpression`, and one for its filters, such as `JinjaFilter`, which extends
`Contracts\Filter`. Both throw an `UnsupportedExpression` for what has no counterpart, which `TagSyntax` catches. `Markup`
keeps track of the values that hold HTML, for languages where these can go through other filters.

To add a language:

1. Decide from its documentation what has a counterpart in Blade. Return `null` for the rest instead of a guess.
2. Write the class, and add it to `Console\SyntaxFinder` under the name for `--syntax`.
3. Add a [fixture](#comparing-with-mjml) that the language itself fills in, and a test for every expression
   and for all that isn't supported.
4. Add a section to [Converting MJML files](docs/converting-mjml.md).

## Templates

Everything about a ready-made email lives in its own folder in `src/Templates`, named after the template:

```
src/Templates/BlackFriday
├── docs
│   ├── images
│   │   ├── desktop.png
│   │   └── phone.png
│   └── README.md
├── resources
│   ├── images
│   │   └── logo.png
│   └── views
│       └── black-friday.blade.php
└── Tests
    ├── Browser
    ├── Feature
    └── Fixtures
```

Nothing has to be registered by hand. `Bjnstnkvc\Mjml\Console\TemplateFinder` finds the view, whose name is the one
people pass to `mjml:template`, and the test suites pick up the tests. The view starts with a Blade comment that tells
what the template is for. Keep it on one line of at most 60 characters, as the command shows it next to the name:

```blade
{{-- A header, a banner, text and a row of icons. --}}
<mjml>
    <mj-body>
        <mj-section>
            <mj-column>
                <mj-image alt="Logo" src="{{ asset('images/mail/black-friday/logo.png') }}" />
            </mj-column>
        </mj-section>
    </mj-body>
</mjml>
```

The command leaves out that comment and copies the rest as it is. It copies the images to `images/mail` in the public
folder of the app, in a folder named after the email. Always link to them with `asset()` and the name of the template,
as above, so the command can put the name of the email there instead.

Write the colors and font of the default theme as `var(--theme-primary)`, `var(--theme-accent)`, `var(--theme-text)` and
`var(--theme-font)`, so the template [follows the app](docs/theming.md#templates). Colors that belong to its pictures
stay as they are. MJML has no themes, so the fixture of the template has the default values instead.

Templates show made-up brands, neutral text and placeholder images only. Describe a new one in its `docs/README.md`,
with the preview images, its contents and the sizes of its images, and add it to the lists in
[the guide](docs/templates.md#templates) and the [README](README.md#templates).

`tests/Feature/Integration/TemplatesTest.php` checks every template by itself: its description, the images it links to,
its size and that it has no mistakes. The tests of a template cover the rest:

- The feature test compares it with what MJML makes of the same email, which goes in `Fixtures` as an `.mjml` file. See
  [Comparing with MJML](#comparing-with-mjml). For a template with social networks, `withOwnIcons()` first puts the
  addresses of the package's icons in MJML's output.
- The browser test extends `Bjnstnkvc\Mjml\Tests\Browser\TemplateTestCase`, which serves the template with its images.
  It also checks that they all load and that nothing is wider than a phone, which leaves the layout to the test itself.

## AI guidelines

[Laravel Boost](https://github.com/laravel/boost) gives the files in `resources/boost` to
[AI assistants](docs/ai-assistants.md) in apps that use the package:

- `guidelines/core.blade.php` is in every session of an assistant, so keep it to the rules that matter most. Boost
  renders it with Blade, which is why all of it is in `@verbatim`.
- `skills/mjml-development/SKILL.md` has everything else, and is read when an assistant works on an email.

The docs aren't part of what Composer installs, so neither file can link to them. `AiGuidelinesTest` compares the
attributes, defaults and nesting in the skill with the components, looks for every command and option, and renders the
emails. Update the text by hand when any of them changes how it works.

## Comparing with MJML

Components are tested against the output of MJML itself. Each fixture is an `.mjml` file in a `Fixtures` folder, with
MJML's output next to it in an `.html` file of the same name. A test passes its path to `assertMatchesMjml()`, from the
`ComparesWithMjml` trait, which renders the same file with the package's components and reports every difference except
formatting.

Node.js is only needed to generate the `.html` files, never to run the tests. Start its container and install MJML with:

```bash
docker compose --profile node up -d
```

```bash
docker compose exec node npm ci
```

Generate the `.html` files after adding or changing a fixture with:

```bash
docker compose exec node npm run fixtures
```

Commit them along with the fixture, and never edit them by hand.

Fixtures named `.invalid.mjml` hold markup MJML complains about. They get a `.txt` file with its warnings instead, which
the tests of the validator compare with the package's own.

Fixtures named `.parsed.mjml` are only read, not rendered. They get a `.json` file with the tags MJML finds in them,
which the tests of the [converter](#reading-mjml-files) compare with the package's own.

Fixtures named `.handlebars.mjml`, `.jinja.mjml`, `.nunjucks.mjml` or `.twig.mjml` are filled in by that language first,
with the data in the `.json` file next to them. Jinja runs in Python and Twig in PHP, which are part of the container.
Add `--build` to the first command above if yours is older than that. Twig itself comes with `composer install`.

Files in a `partials` folder are only there for others to include, so they get no output of their own.

To move to a newer MJML, install it, generate the files again and review what changed with `git diff`:

```bash
docker compose exec node npm install --save-dev --save-exact mjml@latest
```

## Laravel versions

Test against Laravel 12 or 13 by switching the installed version:

```bash
docker compose exec php composer update --with "laravel/framework:^12.0"
```

```bash
docker compose exec php composer update --with "laravel/framework:^13.0"
```
