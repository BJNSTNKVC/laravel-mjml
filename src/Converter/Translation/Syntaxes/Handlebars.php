<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Syntaxes;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Statement;
use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Syntax;
use Bjnstnkvc\Mjml\Converter\Translation\Enums\Check;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Condition;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Literal;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Loop;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Note;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Otherwise;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Output;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Reference;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Role;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Scope;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

readonly class Handlebars implements Syntax
{
    /**
     * Pattern of a text between quotes.
     */
    private const string QUOTED = '(?:"(?:\\\\"|(?!\{\{|}})[^"])*+"|\'(?:\\\\\'|(?!\{\{|}})[^\'])*+\')';

    /**
     * Pattern of a name between square brackets.
     */
    private const string BRACKETED = '\[(?:(?!\{\{|}})[^]])*+]';

    /**
     * Pattern of a key in a path.
     */
    private const string KEY = '(?:'.self::BRACKETED.'|[\p{L}\p{N}_-]++)';

    /**
     * Pattern of a path, with its start and its keys.
     */
    private const string PATH = '~^(?<data>@(?:(?<root>root)(?=[./]|$)[./]?)?)?'
        .'(?<ups>(?:\.\.(?:/|$))*+)'
        .'(?<own>(?:\./|\.$|this(?:[./]|$))?)'
        .'(?<keys>(?:'.self::KEY.'(?:[./]'.self::KEY.')*+)?)$~Du';

    /**
     * Pattern of the parts of an expression.
     */
    private const string PARTS = '~^(?:\{\{\{\{(?<raw>/?)|\{\{\~?(?<sign>#[*>]?|[/^>&*{]?))\s*(?<body>.*?)\s*}?\~?}}(?:}})?$~sD';

    /**
     * Pattern of an argument or an option.
     */
    private const string ARGUMENT = '~\G(?:(?<option>[^\s=()|"\'\[\]]++)=)?'
        .'(?<value>(?<group>\((?:[^()"\']++|'.self::QUOTED.'|(?&group))*+\))|'.self::QUOTED.'|(?:'.self::BRACKETED.'|[^\s=()|"\'\[\]])++)'
        .'(?:\s++|$)~D';

    /**
     * Pattern of the names a block gives its values.
     */
    private const string NAMES = '~\s+as\s+\|\s*(?<names>\w+(?:\s+\w+)?)\s*\|$~D';

    /**
     * Words that are values rather than names.
     */
    private const array VALUES = ['true', 'false', 'null', 'undefined'];

    /**
     * Name of the template language.
     */
    public function name(): string
    {
        return 'Handlebars';
    }

    /**
     * Pattern that finds each expression, with its delimiters.
     */
    public function pattern(): string
    {
        $contents = '(?:'.self::QUOTED.'|'.self::BRACKETED.'|[^"\'[{}])*+';

        // A backslash keeps Handlebars from reading what comes after it, unless there
        // is another one in front of it. A tilde takes the spaces next to it out of
        // the email, so these have to be a part of the expression that has one.
        return '~\\\\(?=\\\\\{\{)'
            .'|(?<!\\\\)\\\\\{\{'
            .'|(?:\s++(?=\{\{\~))?+(?:'
                .'\{\{\~?!--.*?--\~?}}'
                .'|\{\{\~?!(?!--).*?}}'
                .'|\{\{\{\{/?[^{}]*+}}}}'
                ."|\{\{\~?\{{$contents}}\~?}}"
                ."|\{\{(?!\{)\~?{$contents}}}"
            .')(?:(?<=\~}})\s++)?+~s';
    }

    /**
     * Part an expression has in a block.
     */
    public function role(string $expression): Role
    {
        [$sign, $body] = self::split($expression);
        $block = Str::match('~^[^\s(]+~', $body);

        return match (true) {
            self::isElse($sign, $body) => Role::continues(),
            in_array($sign, ['{{{{', '#', '#*', '#>', '^'], true) => Role::opens($block),
            in_array($sign, ['{{{{/', '/'], true) => Role::closes($block),
            default => Role::standsAlone(),
        };
    }

    /**
     * Translate an expression, unless it is not supported.
     */
    public function translate(string $expression, Scope $scope): ?Statement
    {
        if (Str::startsWith($expression, '\\')) {
            return new Literal(Str::after($expression, '\\'));
        }

        $comment = Str::match('~^\s*\{\{\~?!(?:--)?(.*?)(?:--)?\~?}}\s*$~sD', $expression);

        if (Str::isMatch('~^\s*\{\{\~?!~', $expression)) {
            return new Note($comment);
        }

        [$sign, $body] = self::split($expression);

        return match (true) {
            self::isElse($sign, $body) => $this->otherwise(Str::replaceMatches('~^else\s*~', '', $body) ?? '', $scope),
            $sign === '#' => $this->block($body, $scope),
            $sign === '&', $sign === '{' => $this->output($body, $scope, isHtml: true),
            $sign === '' => $this->output($body, $scope),
            default => null,
        };
    }

    /**
     * Split an expression into its sign and its body.
     *
     * @return array{string, string}
     */
    private static function split(string $expression): array
    {
        preg_match(self::PARTS, Str::trim($expression), $match);

        $sign = isset($match['raw']) && Str::startsWith(Str::trim($expression), '{{{{') ? "{{{{{$match['raw']}" : $match['sign'] ?? '';

        return [$sign, $match['body'] ?? ''];
    }

    /**
     * Whether an expression starts the other part of a block.
     */
    private static function isElse(string $sign, string $body): bool
    {
        return ($sign === '^' && $body === '') || ($sign === '' && Str::isMatch('~^else(?:\s|$)~D', $body));
    }

    /**
     * Translate the start of a block.
     */
    private function block(string $body, Scope $scope): ?Statement
    {
        $names = Str::of($body)->match(self::NAMES)->split('~\s+~', flags: PREG_SPLIT_NO_EMPTY)->all();
        $arguments = self::arguments(Str::replaceMatches(self::NAMES, '', $body) ?? $body);

        if ($arguments === null || count($arguments[0]) !== 2) {
            return null;
        }

        [[$helper, $argument], $options] = $arguments;

        $value = $this->value($argument, $scope);

        if (! $value instanceof Reference) {
            return null;
        }

        return match ($helper) {
            'if', 'unless' => $names === [] ? self::condition($helper, $value, $options, $scope) : null,
            'with' => $options === [] ? self::with($value, $names, $scope) : null,
            'each' => $options === [] ? Loop::over($value, $scope, $names[0] ?? null, $names[1] ?? null)->entered() : null,
            default => null,
        };
    }

    /**
     * Translate the start of another part of a block.
     */
    private function otherwise(string $body, Scope $scope): ?Otherwise
    {
        if ($body === '') {
            return new Otherwise;
        }

        $condition = Str::isMatch('~^(?:if|unless)\s~', $body) ? $this->block($body, $scope) : null;

        return $condition instanceof Condition ? new Otherwise($condition) : null;
    }

    /**
     * Create the condition of an if or unless.
     *
     * @param  array<string, string>  $options
     */
    private static function condition(string $helper, Reference $value, array $options, Scope $scope): ?Condition
    {
        $includesZero = $options['includeZero'] ?? 'false';

        if (Arr::except($options, 'includeZero') !== [] || ! in_array($includesZero, ['true', 'false'], true)) {
            return null;
        }

        $check = match (true) {
            $helper === 'if' && $includesZero === 'true' => Check::Present,
            $helper === 'if' => Check::Truthy,
            $includesZero === 'true' => Check::Missing,
            default => Check::Falsy,
        };

        return Condition::when($check, $value, $scope);
    }

    /**
     * Create the condition of a with block.
     *
     * @param  array<int, string>  $names
     */
    private static function with(Reference $value, array $names, Scope $scope): ?Condition
    {
        if (count($names) > 1) {
            return null;
        }

        // Handlebars only goes up a level for a value that names didn't refer to yet,
        // so a path that goes back up from this block would skip the one around it
        // when we were to add a level for the very same value a second time here.
        $entered = $value == $scope->read([]) ? $scope : $scope->enter($value);
        $inside = $entered->with(Arr::mapWithKeys($names, fn (string $name): array => [$name => $value]));

        return Condition::when(Check::Present, $value, $inside);
    }

    /**
     * Translate an expression that prints a value.
     */
    private function output(string $body, Scope $scope, bool $isHtml = false): ?Statement
    {
        $arguments = self::arguments($body);

        if ($arguments === null) {
            return null;
        }

        [$values, $options] = $arguments;

        if ($values[0] === 'log') {
            return new Note(" {$body} ");
        }

        $isLookup = $values[0] === 'lookup';

        if ($options !== [] || (count($values) > 1 && ! $isLookup) || in_array($body, ['if', 'unless', 'each', 'with'], true)) {
            return null;
        }

        $value = $isLookup ? $this->lookup(array_slice($values, 1), $scope) : $this->value($body, $scope);

        return $value instanceof Reference ? new Output($value, $isHtml) : null;
    }

    /**
     * Find the value of an argument.
     */
    private function value(string $argument, Scope $scope): ?Reference
    {
        if (Str::startsWith($argument, '(')) {
            [$values, $options] = self::arguments(Str::trim(Str::substr($argument, 1, -1))) ?? [[''], []];

            return $values[0] === 'lookup' && $options === [] ? $this->lookup(array_slice($values, 1), $scope) : null;
        }

        return $this->path($argument, $scope);
    }

    /**
     * Find the value that a lookup asks for.
     *
     * @param  list<string>  $arguments
     */
    private function lookup(array $arguments, Scope $scope): ?Reference
    {
        if (count($arguments) !== 2) {
            return null;
        }

        [$argument, $field] = $arguments;

        $value = $this->value($argument, $scope);

        if (! $value instanceof Reference) {
            return null;
        }

        if (Str::isMatch('~^(?:["\'].*["\']|\d+)$~sD', $field)) {
            $key = Str::trim($field, '"\'');

            return Reference::accepts($key) ? self::follow($value, [$key]) : null;
        }

        $key = $this->value($field, $scope);

        return $key instanceof Reference ? $value->lookup($key) : null;
    }

    /**
     * Find the value a path leads to.
     */
    private function path(string $path, Scope $scope): ?Reference
    {
        if (in_array($path, self::VALUES, true) || is_numeric($path) || preg_match(self::PATH, $path, $match) !== 1) {
            return null;
        }

        $keys = self::keys($match['keys']);
        $levels = Str::substrCount($match['ups'], '..');

        if ($keys === null) {
            return null;
        }

        if ($match['data'] !== '') {
            return $match['root'] === '' ? self::data($keys, $levels, $scope) : $scope->shared($keys);
        }

        $named = $levels === 0 && $match['own'] === '' && $keys !== [] ? $scope->named($keys[0]) : null;

        if ($named instanceof Reference) {
            return self::follow($named, array_slice($keys, 1));
        }

        $context = $scope->read([], $levels);

        return $context instanceof Reference ? self::follow($context, $keys) : self::shared($keys, $levels, $scope);
    }

    /**
     * Find the value of a path in the email's variables.
     *
     * @param  list<string>  $keys
     */
    private static function shared(array $keys, int $levels, Scope $scope): ?Reference
    {
        $value = $scope->read(array_slice($keys, 0, 1), $levels);

        return $value instanceof Reference ? self::follow($value, array_slice($keys, 1)) : null;
    }

    /**
     * Find what Handlebars tells about a loop.
     *
     * @param  list<string>  $keys
     */
    private static function data(array $keys, int $levels, Scope $scope): ?Reference
    {
        return match ($keys) {
            ['index'] => $scope->progress('index', $levels),
            ['first'] => $scope->progress('first', $levels, isBoolean: true),
            ['last'] => $scope->progress('last', $levels, isBoolean: true),
            ['key'] => $scope->key($levels),
            default => null,
        };
    }

    /**
     * Follow keys from a value.
     *
     * @param  list<string>  $keys
     */
    private static function follow(Reference $value, array $keys): Reference
    {
        return Arr::last($keys) === 'length'
            ? $value->get(...array_slice($keys, 0, -1))->length()
            : $value->get(...$keys);
    }

    /**
     * Read the keys of a path, if all are safe.
     *
     * @return list<string>|null
     */
    private static function keys(string $path): ?array
    {
        preg_match_all('~'.self::KEY.'~u', $path, $matches);

        if (in_array('this', $matches[0], true)) {
            return null;
        }

        $keys = Collection::make($matches[0])->map(fn (string $key): string => Str::trim($key, '[]'));

        return $keys->every(fn (string $key): bool => Reference::accepts($key)) ? array_values($keys->all()) : null;
    }

    /**
     * Read a helper with its arguments and options.
     *
     * @return array{non-empty-list<string>, array<string, string>}|null
     */
    private static function arguments(string $body): ?array
    {
        preg_match_all(self::ARGUMENT, $body, $matches, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);

        $length = 0;
        $values = [];
        $options = [];

        foreach ($matches as $match) {
            $length += strlen((string) $match[0]);

            if (isset($match['option'])) {
                $options[$match['option']] = (string) $match['value'];
            } else {
                $values[] = (string) $match['value'];
            }
        }

        return $values !== [] && $length === strlen($body) ? [$values, $options] : null;
    }
}
