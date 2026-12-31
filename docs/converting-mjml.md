# Converting MJML Files

Emails that already exist as `.mjml` files become Blade emails with one command. It needs no Node.js, and the emails
render as MJML renders the files:

```bash
php artisan mjml:convert emails/welcome.mjml
```

This writes `resources/views/mail/welcome.blade.php`, ready to edit and to [send](sending-emails.md) as `mail.welcome`.
The MJML file stays as it is. What works differently from then on is in [Moving from MJML](moving-from-mjml.md).

## Several files

Pass a folder to convert every `.mjml` file in it. Those in folders below it keep their folder, so
`emails/orders/shipped.mjml` becomes `mail.orders.shipped`. A `node_modules` folder is skipped:

```bash
php artisan mjml:convert emails
```

Several files or folders at once work too:

```bash
php artisan mjml:convert emails/welcome.mjml emails/goodbye.mjml
```

## Shared files

Files an email loads with [`<mj-include>`](../src/Components/Include/docs/README.md) stay as they are, so emails that
shared a footer still do, and so do other tools that use it. Only the path changes, as it now starts at the folder of
the Blade email:

```html
<!-- emails/welcome.mjml -->
<mj-include path="./partials/footer.mjml" />
```

```blade
{{-- resources/views/mail/welcome.blade.php --}}
<mj-include path="../../../emails/partials/footer.mjml" />
```

Keep these files in the app, in the same place, on every server that renders the emails. Convert again with `--force`
after moving them, or change the paths by hand.

The command reads them to find mistakes, and lists them as `INCLUDED`. So are files without `<mjml>`, which are no
emails, and those with `<mjml>` that another email includes. Convert one of the latter alone to get an email of its own.

When a file has [placeholders](#placeholders), every email that includes it passes their values in
[`:data`](../src/Components/Include/docs/README.md#data), also for the files inside that one:

```html
<!-- emails/partials/footer.mjml -->
<mj-text>Sent to {{ email }}</mj-text>
```

```blade
{{-- resources/views/mail/welcome.blade.php --}}
<mj-include path="../../../emails/partials/footer.mjml" :data="['email' => $email]" />
```

After adding a placeholder to a file, add it to `:data` by hand, or convert the emails again with `--force`. When the
service that sends the emails fills one in, take it out of `:data` and the file keeps it as it is.

Blade doesn't run in these files, so loops, conditions and anything in CSS files reach readers as they are. The command
warns about those:

```
emails/partials/footer.mjml .................................................. INCLUDED
⇂ Needs $email
⇂ Line 3 has {{#if vip}}, which emails show as it is. Turn this file into a Blade partial to fill it in
```

To do so, copy the contents of the file to a view, such as `mail/partials/footer.blade.php`, and put
[`@include`](writing-emails.md#partials) in place of the `<mj-include>`. Leave the warning be when another service, such
as the one that sends the emails, takes care of it.

## Placeholders

Files written for another template language have placeholders such as `{{ first_name }}`. Those become Blade variables,
in text and in attributes alike:

| In the MJML file                    | In the Blade email                                               |
|-------------------------------------|------------------------------------------------------------------|
| `{{ first_name }}`                  | `{{ $first_name }}`                                              |
| `{{ order.number }}`                | `{{ data_get($order, 'number') }}`, for arrays and objects alike |
| `{{{ intro }}}` or `{!! $intro !!}` | `{!! $intro !!}`, which prints HTML without escaping it          |

The command tells which variables an email needs, those of the files it includes among them:

```
emails/welcome.mjml ................ resources/views/mail/welcome.blade.php
⇂ Needs $first_name and $order
```

[Pass them to the view](sending-emails.md) when you send it. Laravel throws an error when one is missing, while a value
that isn't in `$order` prints nothing:

```php
return new Content(
    view: 'mail.welcome',
    with: ['first_name' => $this->user->first_name, 'order' => $this->order],
);
```

Without [`--syntax`](#template-languages), only variables are converted. Loops, conditions, filters and the like stay as text,
which readers would see, so the command lists them:

```
⇂ Line 7 has {{#if vip}}, which is not supported
```

They have an `@` in front in the email, or `&#123;` for their first brace in the attributes of a component. Replace them
with [Blade](writing-emails.md), such as `@if($vip)`. Inside a loop, the names of its items need changing as well, as
the command can't tell them from other variables. The names `app`, `component`, `message` and `this`, and those that
start with `_`, are taken by PHP or Laravel, so rename these to something else.

When the service that sends the emails fills in a placeholder itself, write it as `@{{ first_name }}` in the email.

Nothing else in the file runs, with or without `--syntax`. PHP tags, and words that Blade knows as a directive, such as `@if`, reach readers
as text. Their first character is written as an echo, such as `{!! '@' !!}if`.

An MJML file that already has more Blade in it than variables needs no converting. Rename it to `.blade.php` and put it
with your views.

## Template languages

Name the template language that files are written in, and the command converts their loops, conditions and comments too:

```bash
php artisan mjml:convert emails --syntax=jinja
```

| Language                  | Option                |
|---------------------------|-----------------------|
| [Handlebars](#handlebars) | `--syntax=handlebars` |
| [Jinja](#jinja)           | `--syntax=jinja`      |
| [Nunjucks](#nunjucks)     | `--syntax=nunjucks`   |
| [Twig](#twig)             | `--syntax=twig`       |

Pass the right one. Languages that look alike differ in the details, so another one can give an email that looks fine
and isn't.

An `<mj-raw>` with nothing but the start or end of a block isn't needed in Blade, so it is left out. Names inside a
loop belong to its items, so `Needs` only lists what you have to pass to the view.

Conditions use `Value` from the package, as other languages and PHP don't agree on what is false: the text `"0"` is true
in most of them, and an empty collection is false. Replace the checks with your own, such as `@if($vip)`, where the
difference doesn't matter. Those of Twig need none, as it runs in PHP itself.

A variable that is missing makes a condition false and a list empty. One that is printed still has to be passed.

What has no counterpart in Blade stays as text and is listed, along with what is inside it when it is a block. That goes
for blocks that don't end in the same tag, attribute or component they start in, for loops in the attributes of a
component, as Blade runs no `@foreach` there, and for names a variable in PHP can't have.

[Shared files](#shared-files) get the variables they need, also from the item of a loop around the `<mj-include>`. Blocks
inside these files are only listed, with or without `--syntax`, as Blade doesn't run in there.

## Handlebars

With `--syntax=handlebars`, a file written with [Handlebars](https://handlebarsjs.com) becomes:

```html
{{!-- Sent after an order --}}
<mj-raw>{{#each order.products}}</mj-raw>
<mj-section css-class="{{#if @last}}last{{/if}}">
  <mj-column>
    <mj-text>{{name}}, ordered by {{../customer}}</mj-text>
  </mj-column>
</mj-section>
<mj-raw>{{/each}}</mj-raw>
```

```blade
{{-- Sent after an order --}}
@foreach(data_get($order ?? null, 'products') ?? [] as $product)
    <mj-section css-class="{{ $loop->last ? 'last' : '' }}">
        <mj-column>
            <mj-text>{{ data_get($product, 'name') }}, ordered by {{ $customer }}</mj-text>
        </mj-column>
    </mj-section>
@endforeach
```

This email needs `$order` and `$customer`.

| Handlebars                                               | Blade                                                  |
|----------------------------------------------------------|--------------------------------------------------------|
| `{{name}}`, `{{order.number}}`, `{{order.[line items]}}` | `{{ $name }}`, `{{ data_get($order, 'number') }}`      |
| `{{{note}}}`, `{{&note}}`                                | `{!! $note !!}`                                        |
| `{{#if}}`, `{{#unless}}`, `{{else}}`, `{{else if}}`      | `@if`, `@else`, `@elseif`                              |
| `{{#each products}}`, with or without `{{else}}`         | `@forelse` with `@empty`, or `@foreach`                |
| `{{#each products as \|product id\|}}`                   | `@foreach($products ?? [] as $id => $product)`         |
| `{{#with address}}`                                      | `@if`, with the names in it read from `$address`       |
| `this`, `../name`, `@root.name`                          | The variable or item they refer to                     |
| `@index`, `@first`, `@last`, `@key`, `@../index`         | `$loop->index`, `$loop->first` and so on, or `$key`    |
| `{{lookup names id}}`, `products.length`                 | `data_get()`, `Value::length()`                        |
| `{{! note }}`, `{{log name}}`                            | `{{-- note --}}`                                       |
| `\{{name}}`                                              | `@{{name}}`, which prints `{{name}}`                   |
| `{{~name~}}`                                             | `{{ $name }}`, without the spaces next to it           |

Everything else [stays as text](#template-languages):

- Helpers, such as `{{upper name}}` and `{{#if (eq a b)}}`, those of your own included. Work these values out in the
  [Mailable](sending-emails.md), or write them in Blade.
- Partials, such as `{{> footer}}`. Use [`@include`](writing-emails.md#partials) instead.
- Sections, such as `{{#user}}` and `{{^user}}`. Write `{{#if}}`, `{{#with}}` or `{{#each}}` in the file to tell which
  of these it is.
- `{{else each}}` and `{{else with}}`.
- `{{this}}` outside of a loop.

Handlebars also leaves out the rest of a line that has only the start or end of a block on it. Blade keeps it, which can
leave a space between two texts. Browsers and email clients show no more than one.

## Jinja

With `--syntax=jinja`, a file written with [Jinja](https://jinja.palletsprojects.com) becomes:

```html
{# Sent after an order #}
<mj-raw>{% for product in order.products if product.stock > 0 %}</mj-raw>
<mj-section css-class="{{ loop.cycle('odd', 'even') }}">
  <mj-column>
    <mj-text>{{ product.name|upper }}, ordered by {{ customer|default('you') }}</mj-text>
  </mj-column>
</mj-section>
<mj-raw>{% endfor %}</mj-raw>
```

```blade
@use('Bjnstnkvc\Mjml\Helpers\Value')
@use('Illuminate\Support\Str')
{{-- Sent after an order --}}
@foreach(Value::items(data_get($order ?? null, 'products'))->filter(fn ($product): bool => data_get($product, 'stock') > 0) as $product)
    <mj-section css-class="{{ ['odd', 'even'][$loop->index % 2] }}">
        <mj-column>
            <mj-text>{{ Str::of(data_get($product, 'name'))->upper() }}, ordered by {{ $customer ?? 'you' }}</mj-text>
        </mj-column>
    </mj-section>
@endforeach
```

This email needs `$order` and `$customer`.

| Jinja                                                               | Blade                                                 |
|---------------------------------------------------------------------|-------------------------------------------------------|
| `{{ name }}`, `{{ order.number }}`, `{{ names[id] }}`               | `{{ $name }}`, `data_get()`                           |
| `{{ note\|safe }}`                                                  | `{!! $note !!}`                                       |
| `{% if %}`, `{% elif %}`, `{% else %}`                              | `@if`, `@elseif`, `@else`                             |
| `{{ 'a' if vip else 'b' }}`, `{{ name or 'friend' }}`               | `? :`                                                 |
| `and`, `or`, `not`                                                  | `&&`, `\|\|`, `!`                                     |
| `==`, `!=`, `in`, `not in`                                          | `Value::equals()`, `Value::contains()`                |
| `<`, `>`, `<=`, `>=`, `+`, `-`, `*`, `/`, `~`                       | The same in PHP, with `.` for `~`                     |
| `%`                                                                 | `Value::remainder()`                                  |
| `is defined`, `is none`, `is odd`, `is even`, `is divisibleby`      | `!== null`, `% 2 !== 0` and so on                     |
| `{% for product in products %}`, with or without `{% else %}`       | `@forelse` with `@empty`, or `@foreach`               |
| `{% for key, value in order.items() %}`                             | `@foreach($order ?? [] as $key => $value)`            |
| `{% for name in prices %}` with `prices[name]` inside               | `@foreach` with `keys()`                              |
| `{% set total = price * 2 %}`                                       | `@php($total = $price * 2)`                           |
| `{% for product in products if product.stock %}`                    | `@foreach` with a `filter()`                          |
| `loop.index`, `loop.index0`, `loop.first`, `loop.last`              | `$loop->iteration`, `$loop->index` and so on          |
| `loop.length`, `loop.revindex`, `loop.revindex0`, `loop.cycle()`    | `$loop->count`, `$loop->remaining` and so on          |
| `{# note #}`                                                        | `{{-- note --}}`                                      |
| `{{ '{{' }}`, `{% raw %}`                                           | `@{{`, which prints `{{`                              |
| `{%- if vip -%}`                                                    | `@if`, without the spaces next to it                  |

These filters work too:

| Filter                                                                  | Blade                                       |
|-------------------------------------------------------------------------|---------------------------------------------|
| `default`, `d`                                                          | `??`, or `? :` with `true` as second option |
| `upper`, `lower`, `capitalize`, `trim`, `replace`, `urlencode`          | `Str::of()`                                 |
| `title`                                                                 | `Value::title()`                            |
| `length`, `count`                                                       | `Value::count()`                            |
| `first`, `last`, `join`, `sum`                                          | `Value::items()`                            |
| `abs`, `int`, `round`                                                   | `abs()`, `intval()`, `Value::round()`       |
| `format`, also written as `'%.2f' % price`                              | `sprintf()`                                 |
| `e`, `escape`                                                           | Nothing, as `{{ }}` escapes by itself       |

Everything else [stays as text](#template-languages):

- Other filters, such as `{{ name|truncate(20) }}`, tests, such as `is string`, and functions and methods, such as
  `{{ url_for('home') }}` and `{{ date.strftime('%d') }}`. Work these values out in the [Mailable](sending-emails.md), or
  write them in Blade.
- `{% set %}` with several names, with `{% endset %}`, for a `namespace()` or in an attribute of a component. Pass the
  variable to the view instead, as `Needs` lists it wherever it is used.
- `{% include %}`, `{% extends %}` and `{% block %}`. Use [`@include`](writing-emails.md#partials) or
  [`<mj-include>`](#shared-files) instead.
- `{% macro %}`, `{% call %}`, `{% with %}`, `{% filter %}`, `{% trans %}` and `{% autoescape %}`.
- Printing true, false, `none` or a list, and comparing more than two values, as in `{% if 1 < count < 5 %}`.

Check these after a conversion, as PHP and Python work differently here:

- `{{ name }}` is escaped, as Jinja does with `autoescape` on. Without it, add `|safe` to what holds HTML.
- A loop over a dictionary goes through its keys in Jinja. In Blade it only does when something inside looks up a value
  with the key, as in `prices[name]`, and goes through the values otherwise. Write `.items()` in the file when it needs
  the keys. Lists work the same in both.
- A `{% set %}` inside a loop ends with each item, as in Jinja. The view gives such a variable a name of its own, such as
  `$total2`, when the email uses the same name outside of the loop.
- `Needs` also lists a variable that only some parts of an `{% if %}` set, as the app may pass the value for the others.
- A value that is `null` counts as not defined, so `|default` replaces it as well.
- PHP prints numbers without needless decimals: `10.0` becomes `10`, and `0.30000000000000004` becomes `0.3`. Use
  `|format` for prices.

## Nunjucks

With `--syntax=nunjucks`, a file written with [Nunjucks](https://mozilla.github.io/nunjucks) becomes:

```html
{# Sent after an order #}
<mj-raw>{% for product in order.products %}</mj-raw>
<mj-section css-class="{{ 'odd' if loop.index is odd else 'even' }}">
  <mj-column>
    <mj-text>{{ product.name|upper }}, for ${{ product.price.toFixed(2) }}</mj-text>
  </mj-column>
</mj-section>
<mj-raw>{% endfor %}</mj-raw>
```

```blade
@use('Illuminate\Support\Str')
{{-- Sent after an order --}}
@foreach(data_get($order ?? null, 'products') ?? [] as $product)
    <mj-section css-class="{{ $loop->iteration % 2 !== 0 ? 'odd' : 'even' }}">
        <mj-column>
            <mj-text>{{ Str::of(data_get($product, 'name'))->upper() }}, for ${{ number_format(data_get($product, 'price'), 2, '.', '') }}</mj-text>
        </mj-column>
    </mj-section>
@endforeach
```

This email needs `$order`.

| Nunjucks                                                          | Blade                                             |
|-------------------------------------------------------------------|---------------------------------------------------|
| `{{ name }}`, `{{ order.number }}`, `{{ names[id] }}`             | `{{ $name }}`, `data_get()`                       |
| `{{ note\|safe }}`                                                | `{!! $note !!}`                                   |
| `{% if %}`, `{% elif %}` or `{% elseif %}`, `{% else %}`          | `@if`, `@elseif`, `@else`                         |
| `{{ 'a' if vip else 'b' }}`, `{{ name or 'friend' }}`             | `? :`                                             |
| `and`, `or`, `not`                                                | `&&`, `\|\|`, `!`                                 |
| `==`, `!=`, `===`, `!==`                                          | `Value::alike()`, `Value::identical()`            |
| `in`, `not in`                                                    | `Value::contains()`                               |
| `<`, `>`, `<=`, `>=`, `-`, `*`, `/`, `%`, `~`                     | The same in PHP, with `.` for `~`                 |
| `+`, `//`, `**`                                                   | `+`, `.` or `Value::add()`, `floor()` and `pow()` |
| `is defined`, `is none`, `is odd`, `is even`, `is divisibleby(3)` | `!== null`, `% 2 !== 0` and so on                 |
| `is eq()`, `is ne()`, `is gt()`, `is ge()`, `is lt()`, `is le()`  | `Value::identical()`, `>` and so on               |
| `is string`, `is truthy`, `is falsy`                              | `is_string()`, `Value::isSomething()`             |
| `{% for product in products %}`, with or without `{% else %}`     | `@forelse` with `@empty`, or `@foreach`           |
| `{% for key, value in order %}`                                   | `@foreach($order ?? [] as $key => $value)`        |
| `{% for number in range(1, 5) %}`                                 | `@foreach(Value::range(1, 5) as $number)`         |
| `{% asyncEach %}`, `{% asyncAll %}`, `{% ifAsync %}`              | The same as `{% for %}` and `{% if %}`            |
| `{% set total = price * 2 %}`                                     | `@php($total = $price * 2)`                       |
| `loop.index`, `loop.index0`, `loop.first`, `loop.last`            | `$loop->iteration`, `$loop->index` and so on      |
| `loop.length`, `loop.revindex`, `loop.revindex0`                  | `$loop->count`, `$loop->remaining` and so on      |
| `{# note #}`                                                      | `{{-- note --}}`                                  |
| `{{ '{{' }}`, `{% raw %}`, `{% verbatim %}`                       | `@{{`, which prints `{{`                          |
| `{%- if vip -%}`                                                  | `@if`, without the spaces next to it              |

These filters work too:

| Filter                                                                                  | Blade                                        |
|-----------------------------------------------------------------------------------------|----------------------------------------------|
| `default`, `d`                                                                          | `??`, or `? :` with `true` as second option  |
| `upper`, `lower`, `capitalize`, `trim`, `replace`, `truncate`, `striptags`, `urlencode` | `Str::of()`                                  |
| `title`                                                                                 | `Value::title()`                             |
| `length`                                                                                | `Value::count()`                             |
| `first`, `last`, `join`, `sum`, `reverse`, `dictsort`                                   | `Value::items()`                             |
| `batch`, `groupby`, `selectattr`, `rejectattr`                                          | `array_chunk()` and `Value::items()`         |
| `abs`, `int`, `float`, `round`                                                          | `abs()`, `intval()`, `floatval()`, `round()` |
| `nl2br`                                                                                 | `nl2br()`                                    |
| `e`, `escape`, `forceescape`                                                            | Nothing, as `{{ }}` escapes by itself        |

So do these methods and properties of JavaScript:

| Method or property                                        | Blade                                  |
|-----------------------------------------------------------|----------------------------------------|
| `price.toFixed(2)`                                        | `number_format()`                      |
| `name.toUpperCase()`, `name.toLowerCase()`, `name.trim()` | `Str::of()`                            |
| `name.startsWith('a')`, `name.endsWith('a')`              | `Str::startsWith()`, `Str::endsWith()` |
| `names.includes('a')`                                     | `Value::contains()`                    |
| `names.join(', ')`, `name.split(' ')`                     | `Value::items()`, `explode()`          |
| `names.slice(0, 3)`, `names.length`                       | `Value::slice()`, `Value::length()`    |

Everything else [stays as text](#template-languages):

- Other filters, such as `{{ names|sort }}`, tests, such as `is mapping`, and functions and methods, such as
  `{{ url('home') }}` and `{{ date.getFullYear() }}`. Work these values out in the [Mailable](sending-emails.md), or
  write them in Blade.
- Filters with named options, such as `truncate(length=20)`, and regular expressions, such as `r/a/g`.
- `{% set %}` with several names, with `{% endset %}`, with HTML from `|safe` or in an attribute of a component. Pass the
  variable to the view instead, as `Needs` lists it wherever it is used.
- `{% include %}`, `{% extends %}`, `{% import %}` and `{% block %}`. Use [`@include`](writing-emails.md#partials) or
  [`<mj-include>`](#shared-files) instead.
- `{% macro %}`, `{% call %}`, `{% filter %}`, `{% switch %}`, `cycler()` and `joiner()`.
- `not a == b`, which Nunjucks reads as `(not a) == b`. Write `a != b` or `not (a == b)` in the file.
- Printing a list, and comparing more than two values, as in `{% if 1 < count < 5 %}`.

Check these after a conversion, as PHP and JavaScript work differently here:

- `{{ name }}` is escaped, as Nunjucks does by default. With `autoescape` off, add `|safe` to what holds HTML.
- An empty list counts as true, as in JavaScript. A file that checks `{% if products %}` instead of
  `{% if products.length %}` does the same in Blade.
- A `{% set %}` inside a loop changes a variable that the file set before the loop. Any other ends with the loop, and the
  view gives it a name of its own, such as `$total2`, when the email uses the same name outside of the loop.
- The names of a loop, as in `{% for product in products %}`, are empty in its `{% else %}`. In Blade, they are the
  variables with that name from outside of the loop.
- With two names, as in `{% for a, b in points %}`, a loop goes through keys and values. Nunjucks takes both names out of
  each item when `points` is a list, so write `$point[0]` and `$point[1]` for these.
- `groupby` keeps the order of the list. JavaScript puts groups with a whole number as their key first, from low to high.
- `{{ vip }}` prints `1` or nothing when the app passes true or false, and not `true` or `false`.
- `+` adds up two variables that both hold a number, even when these are texts. Use `~` to join them.
- `%` only counts whole numbers, and `round` and `toFixed()` round halves away from zero.
- `Needs` also lists a variable that only some parts of an `{% if %}` set, or only a loop, as the app may pass the value
  for the others.
- A value that is `null` counts as not defined, so `|default` replaces it as well.

## Twig

With `--syntax=twig`, a file written with [Twig](https://twig.symfony.com) becomes:

```html
{# Sent after an order #}
<mj-raw>{% for product in order.products|filter(product => product.stock > 0) %}</mj-raw>
<mj-section css-class="{{ cycle(['odd', 'even'], loop.index0) }}">
  <mj-column>
    <mj-text>{{ product.name|upper }}, ordered by {{ customer ?? 'you' }}</mj-text>
  </mj-column>
</mj-section>
<mj-raw>{% endfor %}</mj-raw>
```

```blade
@use('Bjnstnkvc\Mjml\Helpers\Value')
@use('Illuminate\Support\Str')
{{-- Sent after an order --}}
@foreach(Value::items(data_get($order ?? null, 'products'))->filter(fn ($product) => data_get($product, 'stock') > 0) as $product)
    <mj-section css-class="{{ ['odd', 'even'][$loop->index % 2] }}">
        <mj-column>
            <mj-text>{{ Str::upper(data_get($product, 'name')) }}, ordered by {{ $customer ?? 'you' }}</mj-text>
        </mj-column>
    </mj-section>
@endforeach
```

This email needs `$order` and `$customer`.

| Twig                                                                | Blade                                                    |
|---------------------------------------------------------------------|----------------------------------------------------------|
| `{{ name }}`, `{{ order.number }}`, `{{ names[id] }}`               | `{{ $name }}`, `data_get()`                              |
| `{{ note\|raw }}`                                                   | `{!! $note !!}`                                          |
| `{% if %}`, `{% elseif %}`, `{% else %}`                            | `@if`, `@elseif`, `@else`                                |
| `{{ vip ? 'a' : 'b' }}`, `{{ name ?: 'friend' }}`, `??`             | The same in PHP                                          |
| `and`, `or`, `not`                                                  | `&&`, `\|\|`, `!`                                        |
| `==`, `!=`, `<`, `>`, `<=`, `>=`, `<=>`, `===`, `!==`               | The same in PHP                                          |
| `+`, `-`, `*`, `/`, `%`, `//`, `**`, `~`                            | The same in PHP, `floor()`, `pow()` and `.`              |
| `in`, `not in`                                                      | `in_array()`, `Value::includes()`                        |
| `starts with`, `ends with`, `matches`                               | `Str::startsWith()`, `Str::endsWith()`, `Str::isMatch()` |
| `is defined`, `is null`, `is odd`, `is even`, `is divisible by`     | `!== null`, `% 2 !== 0` and so on                        |
| `is empty`, `is iterable`, `is same as`                             | `Value::isMissing()`, `is_iterable()`, `===`             |
| `{% for product in products %}`, with or without `{% else %}`       | `@forelse` with `@empty`, or `@foreach`                  |
| `{% for key, value in order %}`                                     | `@foreach($order ?? [] as $key => $value)`               |
| `{% for number in 1..5 %}`, `range(1, 5)`                           | `@foreach(range(1, 5) as $number)`                       |
| `loop.index`, `loop.first`, `loop.length`, `loop.parent.loop.index` | `$loop->iteration`, `$loop->first` and so on             |
| `cycle(['odd', 'even'], loop.index0)`, `max()`, `min()`, `date()`   | A list with `%`, `max()`, `min()`, `Value::date()`       |
| `{% set total = price * 2 %}`                                       | `@php($total = $price * 2)`                              |
| `{{ "Hello #{name}" }}`                                             | `{{ 'Hello ' . $name }}`                                 |
| `{# note #}`                                                        | `{{-- note --}}`                                         |
| `{{ '{{' }}`, `{% verbatim %}`                                      | `@{{`, which prints `{{`                                 |
| `{%- if vip -%}`, `{%~ if vip ~%}`                                  | `@if`, without the spaces next to it                     |

These filters work too:

| Filter                                                                 | Blade                                              |
|------------------------------------------------------------------------|----------------------------------------------------|
| `default`                                                              | `Value::isPresent()` with `? :`, or `??`           |
| `upper`, `lower`, `title`, `capitalize`                                | `Str::upper()` and so on                           |
| `trim`, `striptags`, `replace`, `split`, `url_encode`, `nl2br`         | `trim()`, `strip_tags()`, `strtr()` and so on      |
| `format`, `number_format`, `abs`, `round`                              | `sprintf()`, `number_format()`, `abs()`, `round()` |
| `date`, `date_modify`                                                  | `Value::date()`                                    |
| `length`, `slice`, also written as `[1:2]`                             | `Value::count()`, `Value::slice()`                 |
| `first`, `last`, `join`, `keys`, `column`, `merge`, `reverse`, `batch` | `Value::items()`                                   |
| `filter`, `map`, `sort`, `find`, `reduce`, with an arrow function      | `Value::items()`, with the same function           |
| `e`, `escape`                                                          | Nothing, as `{{ }}` escapes by itself              |

Everything else [stays as text](#template-languages):

- Other filters, such as `{{ note|markdown_to_html }}`, tests, such as `is constant`, and functions, such as
  `{{ url('home') }}`. Work these values out in the [Mailable](sending-emails.md), or write them in Blade.
- Methods with brackets, such as `{{ user.fullName() }}`. Write them in Blade, as `{{ $user->fullName() }}`.
- `{% set %}` with several names, with `{% endset %}` or in an attribute of a component. Pass the variable to the view
  instead, as `Needs` lists it wherever it is used.
- `{% include %}`, `{% extends %}`, `{% embed %}` and `{% block %}`. Use [`@include`](writing-emails.md#partials) or
  [`<mj-include>`](#shared-files) instead.
- `{% macro %}`, `{% apply %}`, `{% with %}`, `{% trans %}` and `{% autoescape %}`.

Check these after a conversion, as Twig and Blade work differently here:

- `{{ order.number }}` also calls a method in Twig, such as `getNumber()` or `number()`. In Blade it only reads the item
  of an array or the property of an object, which attributes of models are too. Write `$order->getNumber()` for others.
- A variable that is missing prints nothing in Twig, unless `strict_variables` is on. Laravel throws an error instead, so
  pass all that `Needs` lists.
- `{{ name }}` is escaped, as Twig does by default. With `autoescape` off, add `|raw` to what holds HTML.
- A value that is `null` counts as not defined.
- `Needs` also lists a variable that only some parts of an `{% if %}` set, or only a loop, as the app may pass the value
  for the others.
- `|date` without a format always gives one such as `March 4, 2026 05:06`, in the time zone of the app.
- Twig leaves out a line break after a tag. Blade keeps it, which can leave a space between two texts.

## Options

| Option     | Description                                                                  |
|------------|------------------------------------------------------------------------------|
| `--output` | Folder to write the emails to, instead of `resources/views/mail`.            |
| `--force`  | Overwrite emails that already exist.                                         |
| `--syntax` | Template language of the files: `handlebars`, `jinja`, `nunjucks` or `twig`. |

Without `--force`, an email that already exists is never touched, so one you edited is safe when the command runs again.
Two files that would become the same email are never both written, not even with `--force`.

An email is named after its file. Only dots become hyphens, as Laravel reads them as folders: `welcome.v2.mjml` becomes
`mail.welcome-v2`.

## What changes

The tags and attributes stay MJML's own, neatly indented. If they are [turned off](writing-emails.md#tags), the emails
use the ones with `x-`. A few things are written differently, so the email stays the same:

- HTML comments stay, except those with components in them. These become Blade comments, and readers no longer get them.
- Attributes without a value, such as `inline`, become `inline=""`.
- A `data` attribute on an `<mj-include>` is left out, as it does nothing in MJML.
- MJML tags in the text of a component get `@verbatim` around them, as MJML doesn't render those either. With variables
  in the same text, their first character is written as an echo instead.

## Mistakes

The command shows what needs a look below the name of each file, with the line in it. It ends with the number of files
to check, or tells you that there is nothing to fix:

```
emails/welcome.mjml ................ resources/views/mail/welcome.blade.php
⇂ Line 9 (mj-section) — Attribute pading is illegal
⇂ Line 12 (mj-text) — mj-text is never closed, so MJML leaves out its contents
⇂ Line 20 (mj-chart) — mj-chart is not part of MJML, and the app has no Blade component with that name

 WARN  The app has no Blade component yet for mj-chart. Emails with such a tag can't render until you add one or remove the tag.

 WARN  Converted 1 email. Check what is listed below 1 file.
```

| Found in the file              | In the email                                                             |
|--------------------------------|--------------------------------------------------------------------------|
| Attribute MJML doesn't know    | Stays, and does nothing. One with a name Blade can't read is left out.   |
| Component MJML doesn't know    | Stays, and [needs a component](#components-mjml-doesnt-have) in the app. |
| Component in the wrong place   | Stays, and may look different than you expect.                           |
| HTML tag between components    | Stays, but readers never get it. Any components inside it still show.    |
| Tag that starts with `x-`      | Is left out, as Blade would run it. Any components inside it still show. |
| Tag that isn't closed          | Is closed, and keeps its contents.                                       |

The email is written all the same. A file is only left out, and marked as `FAILED`, when part of the email would be lost:
when a tag never ends, when the file isn't saved as UTF-8, when there is more next to its `<mjml>`, or when a file it
includes is missing or can't be read. The others are still converted, and the command ends with an error code.

Unknown attributes, misplaced components and HTML tags are also [reported](finding-mistakes.md) whenever the email
renders, so those still there turn up in the log or in tests.

## Components MJML doesn't have

MJML can be extended with components from others, such as `<mj-chart>`. The package doesn't have those, so an email with
one throws an error until you do one of these:

- Remove the tag from the email, also from its `<mj-attributes>`.
- Add a [component of your own](writing-emails.md#components-of-your-own) with the same name, such as
  `resources/views/components/mj-chart.blade.php`. Put any HTML in it in
  [`<mj-raw>`](../src/Components/Raw/docs/README.md), as columns only take components:

```blade
@props(['type'])

<mj-raw>
    <tr>
        <td><img src="https://example.com/{{ $type }}.png" alt="" /></td>
    </tr>
</mj-raw>
```

The command doesn't report a component the app already has. Files loaded with `<mj-include>` only find class components
that are registered with `Blade::component()`, and leave out all others.
