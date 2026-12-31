<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Expressions;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Expression;
use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Operand;
use Bjnstnkvc\Mjml\Converter\Translation\Enums\Kind;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Literal;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Output;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Formula;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Reference;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Scope;
use Bjnstnkvc\Mjml\Exceptions\UnsupportedExpression;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Override;
use WeakMap;

readonly class TwigExpression extends Expression
{
    /**
     * Precedence of operators between two values.
     */
    private const array OPERATORS = [
        '?' => 0,
        '?:' => 5,
        'or' => 10,
        'and' => 15,
        '==' => 20,
        '!=' => 20,
        '===' => 20,
        '!==' => 20,
        '<=>' => 20,
        '<' => 20,
        '<=' => 20,
        '>' => 20,
        '>=' => 20,
        'in' => 20,
        'not in' => 20,
        'matches' => 20,
        'starts with' => 20,
        'ends with' => 20,
        '..' => 25,
        '+' => 30,
        '-' => 30,
        '~' => 40,
        '*' => 60,
        '/' => 60,
        '//' => 60,
        '%' => 60,
        'is' => 100,
        '**' => 200,
        '??' => 300,
    ];

    /**
     * Operators that start with those on their right.
     */
    private const array RIGHT = ['?', '?:', '**', '??'];

    /**
     * Precedence of "not" in front of a value.
     */
    private const int NOT = 50;

    /**
     * Precedence of a sign in front of a value.
     */
    private const int SIGN = 500;

    /**
     * Words that are never the name of a value.
     */
    private const array KEYWORDS = ['and', 'or', 'xor', 'not', 'in', 'is', 'matches'];

    /**
     * Filters that take a function.
     */
    private const array CALLBACKS = ['filter', 'find', 'map', 'reduce', 'sort'];

    /**
     * Values with HTML, as they are printed.
     *
     * @var WeakMap<Operand, Operand>
     */
    private WeakMap $html;

    /**
     * Escaped values, as they were before.
     *
     * @var WeakMap<Operand, Operand>
     */
    private WeakMap $escaped;

    /**
     * Create a new expression instance.
     *
     * @param  Tokens  $tokens  Tokens it reads, which are gone afterwards.
     * @param  Scope  $scope  Scope of the names in it.
     */
    public function __construct(Tokens $tokens, Scope $scope)
    {
        parent::__construct($tokens, $scope);

        $this->html = new WeakMap;
        $this->escaped = new WeakMap;
    }

    /**
     * Read a value, or the choice between two.
     *
     * @throws UnsupportedExpression
     */
    public function value(): Operand
    {
        return self::untyped($this->read(0));
    }

    /**
     * Read a value that a condition checks.
     *
     * @throws UnsupportedExpression
     */
    #[Override]
    public function condition(): Operand
    {
        return Formula::truth($this->value());
    }

    /**
     * Read a value that is printed.
     *
     * @throws UnsupportedExpression
     */
    public function output(): Literal|Output
    {
        $value = $this->value();

        self::requirePrintable($value);

        // Twig never escapes a text that is written in the template itself. The values
        // around it still are, so a choice between the two needs each of its parts
        // printed in its own way, while Blade can escape anything else by itself.
        return match (true) {
            $value instanceof Formula && $value->text !== null => new Literal($value->text),
            isset($this->escaped[$value]) => new Output($this->escaped[$value]),
            isset($this->html[$value]) => new Output($this->html[$value], isHtml: true),
            default => new Output($value),
        };
    }

    /**
     * Read a value with the operators that bind strongly enough.
     *
     * @throws UnsupportedExpression
     */
    private function read(int $precedence): Operand
    {
        $value = $this->signed();

        while (($operator = $this->operator($precedence)) !== null) {
            $value = $this->operation($value, $operator);
        }

        return $value;
    }

    /**
     * Take the next operator, when it binds strongly enough.
     */
    private function operator(int $precedence): ?string
    {
        $operators = Arr::where(self::OPERATORS, fn (int $own): bool => $own >= $precedence);

        foreach (array_keys($operators) as $operator) {
            if ($this->tokens->skip(...explode(' ', $operator))) {
                return $operator;
            }
        }

        return null;
    }

    /**
     * Read the rest of an operation.
     *
     * @throws UnsupportedExpression
     */
    private function operation(Operand $value, string $operator): Operand
    {
        if ($operator === '?') {
            return $this->choice($value);
        }

        if ($operator === 'is') {
            return $this->test($value);
        }

        $precedence = self::OPERATORS[$operator] ?? 0;
        $isRight = in_array($operator, self::RIGHT, true);
        $other = $this->read($isRight ? $precedence : $precedence + 1);

        return match ($operator) {
            '?:' => $this->choose($value, $value, $other),
            '??' => $this->fallback($value, $other),
            'or', 'and' => $this->junction($operator, $value, $other),
            'in' => self::contains($other, $value),
            'not in' => Formula::not(self::contains($other, $value)),
            'matches' => self::matches($value, $other),
            'starts with' => self::compare('Str::startsWith', $value, $other),
            'ends with' => self::compare('Str::endsWith', $value, $other),
            '..' => Formula::call('range', Kind::List, $value, $other),
            '~' => self::join($value, $other),
            '+', '-', '*', '/', '%' => self::calculate($value, $operator, $other),
            '//' => Formula::call('intval', Kind::Number, Formula::call('floor', Kind::Number, self::calculate($value, '/', $other))),
            '**' => self::power($value, $other),
            '<=>' => Formula::operation($value, $operator, $other, Kind::Number),
            default => Formula::operation($value, $operator, $other, Kind::Boolean),
        };
    }

    /**
     * Read a value with any sign in front of it.
     *
     * @throws UnsupportedExpression
     */
    private function signed(): Operand
    {
        $sign = $this->tokens->takeOneOf('not', '-', '+');

        if ($sign === null) {
            return $this->path();
        }

        $value = $this->read($sign === 'not' ? self::NOT : self::SIGN);

        if ($sign === 'not') {
            return Formula::not(Formula::truth($value));
        }

        // A sign binds more strongly than a power in the grammar of Twig, which then writes
        // both to PHP without brackets, where it is the other way around. The result
        // of PHP is the one that emails have, so the power will go first here.
        if ($this->tokens->skip('**')) {
            $value = self::power($value, $this->read(self::OPERATORS['**']));
        }

        self::requireNumbers($value);

        return $sign === '-' ? Formula::negative($value) : $value;
    }

    /**
     * Read a value with its path and filters.
     *
     * @throws UnsupportedExpression
     */
    private function path(): Operand
    {
        $value = $this->primary();

        while (($sign = $this->tokens->takeOneOf('.', '?.', '[', '|')) !== null) {
            $value = match ($sign) {
                '|' => $this->filter($value),
                '[' => $this->subscript($value),
                default => $this->attribute($value),
            };
        }

        return $value;
    }

    /**
     * Read a value on its own.
     *
     * @throws UnsupportedExpression
     */
    private function primary(): Operand
    {
        $token = $this->tokens->take();

        return match (true) {
            $token === '(' => $this->group(),
            $token === '[' => Formula::list(...$this->values(']')),
            $token === '{' => $this->mapping(),
            in_array($token, ['true', 'TRUE'], true) => Formula::boolean(true),
            in_array($token, ['false', 'FALSE'], true) => Formula::boolean(false),
            in_array($token, ['null', 'NULL', 'none', 'NONE'], true) => Formula::blank(),
            Tokens::isQuoted($token) => $this->quoted($token),
            Tokens::isNumber($token) => Formula::number($token),
            in_array($token, self::KEYWORDS, true), ! Tokens::isName($token) => throw new UnsupportedExpression,
            $this->tokens->skip('(') => $this->function($token),
            $token === 'loop' => $this->loop(),
            default => $this->scope->find($token) ?? throw new UnsupportedExpression,
        };
    }

    /**
     * Read a text, which can have values in it.
     *
     * @throws UnsupportedExpression
     */
    private function quoted(string $token): Operand
    {
        if (Str::startsWith($token, "'") || Str::doesntContain($token, '#{')) {
            return $this->constant(self::text($token));
        }

        $parts = preg_split('~#\{([^{}"]*+)}~', Str::substr($token, 1, -1), flags: PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $values = [];

        foreach ($parts as $index => $part) {
            $isText = $index % 2 === 0;

            if ($isText && Str::isMatch('~#\{|\\\\$~D', $part)) {
                throw new UnsupportedExpression;
            }

            if (! $isText || $part !== '') {
                $values[] = $isText ? Formula::text(self::text("\"{$part}\"")) : $this->interpolated($part);
            }
        }

        $first = array_shift($values) ?? throw new UnsupportedExpression;

        return Collection::make($values)->reduce(fn (Operand $joined, Operand $value): Operand => self::join($joined, $value), $first);
    }

    /**
     * Read a value inside a text.
     *
     * @throws UnsupportedExpression
     */
    private function interpolated(string $contents): Operand
    {
        $tokens = Tokens::read($contents);
        $value = (new self($tokens, $this->scope))->value();

        $tokens->finish();

        return $value;
    }

    /**
     * Create a text that the template itself has.
     */
    private function constant(string $text): Formula
    {
        $value = Formula::text($text);

        if (Str::isMatch('~[<>&"\']~', $text)) {
            $this->html[$value] = $value;
        }

        return $value;
    }

    /**
     * Read the rest of a list with keys.
     *
     * @throws UnsupportedExpression
     */
    private function mapping(): Operand
    {
        $items = [];

        while (! $this->tokens->skip('}')) {
            if ($items !== []) {
                $this->tokens->expect(',');
            }

            if (! $this->tokens->follow('}')) {
                $items[] = $this->pair();
            }
        }

        return Formula::map($items);
    }

    /**
     * Read a key and its value.
     *
     * @return array{Operand, Operand}
     *
     * @throws UnsupportedExpression
     */
    private function pair(): array
    {
        $token = $this->tokens->take();

        $key = match (true) {
            $token === '(' => $this->group(),
            Tokens::isQuoted($token) => Formula::text(self::text($token)),
            Tokens::isNumber($token) => Formula::number($token),
            Tokens::isName($token) => Formula::text($token),
            default => throw new UnsupportedExpression,
        };

        if (Tokens::isName($token) && in_array($this->tokens->next(), [',', '}'], true)) {
            return [$key, $this->scope->find($token) ?? throw new UnsupportedExpression];
        }

        $this->tokens->expect(':');

        return [$key, $this->value()];
    }

    /**
     * Read the rest of what Twig tells about a loop.
     *
     * @throws UnsupportedExpression
     */
    private function loop(): Operand
    {
        $levels = 0;

        while ($this->tokens->skip('.', 'parent', '.', 'loop')) {
            $levels++;
        }

        $this->tokens->expect('.');

        return $this->progress($this->tokens->takeName(), $levels) ?? throw new UnsupportedExpression;
    }

    /**
     * Read the arguments of a function and call it.
     *
     * @throws UnsupportedExpression
     */
    private function function(string $name): Operand
    {
        if ($name === 'cycle') {
            return $this->cycle();
        }

        $arguments = $this->values(')');
        $count = count($arguments);

        return match (true) {
            $name === 'range' && ($count === 2 || $count === 3) => Formula::call('range', Kind::List, ...$arguments),
            in_array($name, ['max', 'min'], true) && $count > 1 => Formula::call($name, Kind::Unknown, ...$arguments),
            in_array($name, ['max', 'min'], true) && $count === 1 => Formula::call($name, Kind::Unknown, TwigFilter::all($arguments[0])),
            $name === 'date' && $count < 3 => Formula::call('Value::date', Kind::Unprintable, ...$arguments),
            default => throw new UnsupportedExpression,
        };
    }

    /**
     * Read the values that take turns, and the position.
     *
     * @throws UnsupportedExpression
     */
    private function cycle(): Operand
    {
        $this->tokens->expect('[');

        $values = $this->values(']');

        $this->tokens->expect(',');

        $position = $this->value();

        $this->tokens->expect(')');

        self::requireNumbers($position);

        return $values === [] ? throw new UnsupportedExpression : Formula::cycle($position, $values);
    }

    /**
     * Read a key after a dot.
     *
     * @throws UnsupportedExpression
     */
    private function attribute(Operand $value): Reference
    {
        $list = self::requireList($value);

        if ($this->tokens->skip('(')) {
            return $list->lookup($this->group());
        }

        $key = $this->tokens->take();

        return $this->tokens->follow('(') ? throw new UnsupportedExpression : self::follow($list, $key);
    }

    /**
     * Read a key or a range between square brackets.
     *
     * @throws UnsupportedExpression
     */
    private function subscript(Operand $value): Operand
    {
        $start = $this->tokens->follow(':') ? Formula::number('0') : $this->value();

        if ($this->tokens->skip(':')) {
            $arguments = $this->tokens->follow(']') ? [$start] : [$start, $this->value()];

            $this->tokens->expect(']');

            return TwigFilter::apply('slice', $value, $arguments);
        }

        $this->tokens->expect(']');

        $list = self::requireList($value);

        return $start instanceof Formula && $start->text !== null
            ? self::follow($list, $start->text)
            : $list->lookup($start);
    }

    /**
     * Read a filter and apply it to a value.
     *
     * @throws UnsupportedExpression
     */
    private function filter(Operand $value): Operand
    {
        $name = $this->tokens->takeName();
        $isCallback = in_array($name, self::CALLBACKS, true) && $this->tokens->follow('(');
        $arguments = $isCallback ? $this->callback() : $this->arguments(['=', ':']);

        return match ($name) {
            'raw' => $this->raw($value, $arguments),
            'e', 'escape' => $this->escape($value, $arguments),
            'nl2br' => $this->breakLines($value, $arguments),
            default => TwigFilter::apply($name, $value, $arguments),
        };
    }

    /**
     * Read the function that a filter takes.
     *
     * @return list<Operand>
     *
     * @throws UnsupportedExpression
     */
    private function callback(): array
    {
        $this->tokens->expect('(');

        $names = $this->parameters();
        $scope = $this->scope->callback($names);
        $parameters = array_values(Arr::map($names, fn (string $name): string => $scope->named($name)?->name() ?? $name));
        $body = (new self($this->tokens, $scope))->value();

        if ($this->tokens->skip(')')) {
            return [Formula::arrow($parameters, $body)];
        }

        $this->tokens->expect(',');

        $others = $this->values(')');

        return [Formula::arrow($parameters, $body), ...$others];
    }

    /**
     * Read the parameters of a function.
     *
     * @return non-empty-list<string>
     *
     * @throws UnsupportedExpression
     */
    private function parameters(): array
    {
        $hasBrackets = $this->tokens->skip('(');
        $names = [$this->tokens->takeName()];

        while ($hasBrackets && $this->tokens->skip(',')) {
            $names[] = $this->tokens->takeName();
        }

        if ($hasBrackets) {
            $this->tokens->expect(')');
        }

        $this->tokens->expect('=>');

        return $names;
    }

    /**
     * Print a value without escaping it.
     *
     * @param  array<int|string, Operand>  $arguments
     *
     * @throws UnsupportedExpression
     */
    private function raw(Operand $value, array $arguments): Operand
    {
        if ($arguments !== []) {
            throw new UnsupportedExpression;
        }

        $raw = clone $value;

        $this->html[$raw] = $value;

        return $raw;
    }

    /**
     * Escape a value for HTML.
     *
     * @param  array<int|string, Operand>  $arguments
     *
     * @throws UnsupportedExpression
     */
    private function escape(Operand $value, array $arguments): Operand
    {
        self::requirePrintable($value);

        $strategy = $arguments[0] ?? null;
        $isHtml = $strategy === null || ($strategy instanceof Formula && $strategy->text === 'html');

        if (! $isHtml || count($arguments) > 1) {
            throw new UnsupportedExpression;
        }

        $escaped = Formula::call('e', Kind::Text, $value);

        $this->html[$escaped] = $escaped;
        $this->escaped[$escaped] = $value;

        return $escaped;
    }

    /**
     * Add a tag to every line break of a value.
     *
     * @param  array<int|string, Operand>  $arguments
     *
     * @throws UnsupportedExpression
     */
    private function breakLines(Operand $value, array $arguments): Operand
    {
        self::requirePrintable($value);

        if ($arguments !== []) {
            throw new UnsupportedExpression;
        }

        $lines = Formula::call('nl2br', Kind::Text, $this->printed($value));

        $this->html[$lines] = $lines;

        return $lines;
    }

    /**
     * Read the values to choose between.
     *
     * @throws UnsupportedExpression
     */
    private function choice(Operand $condition): Operand
    {
        if ($this->tokens->skip(':')) {
            return $this->choose($condition, $condition, $this->read(self::OPERATORS['?:']));
        }

        $value = $this->value();
        $other = $this->tokens->takeOneOf(':') === null ? Formula::text('') : $this->value();

        return $this->choose($condition, $value, $other);
    }

    /**
     * Choose between two values.
     */
    private function choose(Operand $condition, Operand $value, Operand $other): Operand
    {
        [$value, $other] = [self::untyped($value), self::untyped($other)];

        $test = Formula::truth($condition);
        $choice = Formula::choice($test, $value, $other);

        if ($this->hasHtml($value, $other)) {
            $this->html[$choice] = Formula::choice($test, $this->printed($value), $this->printed($other));
        }

        return $choice;
    }

    /**
     * Give a value another one to fall back on.
     */
    private function fallback(Operand $value, Operand $other): Operand
    {
        [$value, $other] = [self::untyped($value), self::untyped($other)];

        $fallback = Formula::fallback($value, $other);

        if ($this->hasHtml($value, $other)) {
            $exists = Formula::operation($value, '!==', Formula::nothing(), Kind::Boolean);

            $this->html[$fallback] = Formula::choice($exists, $this->printed($value), $this->printed($other));
        }

        return $fallback;
    }

    /**
     * Whether some of these values have HTML.
     */
    private function hasHtml(Operand ...$values): bool
    {
        return Arr::first($values, fn (Operand $value): bool => isset($this->html[$value])) !== null;
    }

    /**
     * Value as HTML, escaped unless it is that already.
     */
    private function printed(Operand $value): Operand
    {
        $isPlain = $value instanceof Formula && $value->text !== null;

        return $this->html[$value] ?? ($isPlain ? $value : Formula::call('e', Kind::Text, $value));
    }

    /**
     * Read values with "and" or "or" between them.
     *
     * @throws UnsupportedExpression
     */
    private function junction(string $operator, Operand $value, Operand $other): Operand
    {
        $truths = [Formula::truth($value), Formula::truth($other)];

        while ($this->tokens->skip($operator)) {
            $truths[] = Formula::truth($this->read(self::OPERATORS[$operator] + 1));
        }

        return $operator === 'or' ? Formula::any($truths) : Formula::all($truths);
    }

    /**
     * Read a test and apply it to a value.
     *
     * @throws UnsupportedExpression
     */
    private function test(Operand $value): Operand
    {
        [$same, $different] = $this->tokens->skip('not') ? ['!==', '==='] : ['===', '!=='];

        $isDivision = $this->tokens->skip('divisible', 'by');
        $isComparison = ! $isDivision && $this->tokens->skip('same', 'as');

        if ($isDivision || $isComparison) {
            $other = $this->tokens->skip('(') ? $this->group() : $this->read(self::OPERATORS['is']);

            return $isDivision
                ? self::remainder($value, $other, $same)
                : Formula::operation($value, $same, $other, Kind::Boolean);
        }

        $isPositive = $same === '===';
        $name = $this->tokens->takeName();

        return match ($name) {
            'defined' => $value instanceof Reference
                ? Formula::operation($value, $different, Formula::nothing(), Kind::Boolean)
                : throw new UnsupportedExpression,
            'null', 'none' => Formula::operation($value, $same, Formula::nothing(), Kind::Boolean),
            'true', 'false' => Formula::operation($value, $same, Formula::boolean($name === 'true'), Kind::Boolean),
            'empty' => Formula::call($isPositive ? 'Value::isMissing' : 'Value::isPresent', Kind::Boolean, $value),
            'iterable' => $isPositive ? self::iterable($value) : Formula::not(self::iterable($value)),
            'odd' => self::remainder($value, Formula::number('2'), $different),
            'even' => self::remainder($value, Formula::number('2'), $same),
            default => throw new UnsupportedExpression,
        };
    }

    /**
     * Check whether a loop can go through a value.
     */
    private static function iterable(Operand $value): Operand
    {
        return Formula::call('is_iterable', Kind::Boolean, $value);
    }

    /**
     * Look for a value in another one.
     */
    private static function contains(Operand $value, Operand $item): Operand
    {
        return $value->kind === Kind::List
            ? Formula::call('in_array', Kind::Boolean, $item, $value)
            : Formula::call('Value::includes', Kind::Boolean, $value, $item);
    }

    /**
     * Compare a value with a regular expression.
     *
     * @throws UnsupportedExpression
     */
    private static function matches(Operand $value, Operand $pattern): Operand
    {
        $text = $pattern instanceof Formula ? $pattern->text : null;

        if ($text === null || @preg_match($text, '') === false) {
            throw new UnsupportedExpression;
        }

        return Formula::call('Str::isMatch', Kind::Boolean, $pattern, $value);
    }

    /**
     * Compare a value with the start or end of another.
     *
     * @throws UnsupportedExpression
     */
    private static function compare(string $function, Operand $value, Operand $other): Operand
    {
        // Laravel finds an empty text nowhere, while Twig finds it at the start and end
        // of any other. There is no reason to look for one in an email, so it will
        // stay as it is and be pointed out, as it can only be there by mistake.
        $isEmpty = $other instanceof Formula && $other->text === '';

        return $isEmpty ? throw new UnsupportedExpression : Formula::call($function, Kind::Boolean, $value, $other);
    }

    /**
     * Join two values into a text.
     *
     * @throws UnsupportedExpression
     */
    private static function join(Operand $value, Operand $other): Operand
    {
        self::requirePrintable($value);
        self::requirePrintable($other);

        return Formula::operation($value, '.', $other, Kind::Text);
    }

    /**
     * Calculate with two numbers.
     *
     * @throws UnsupportedExpression
     */
    private static function calculate(Operand $value, string $operator, Operand $other): Operand
    {
        self::requireNumbers($value, $other);

        return Formula::operation($value, $operator, $other, Kind::Number);
    }

    /**
     * Raise a number to a power.
     *
     * @throws UnsupportedExpression
     */
    private static function power(Operand $value, Operand $exponent): Operand
    {
        self::requireNumbers($value, $exponent);

        return Formula::call('pow', Kind::Number, $value, $exponent);
    }

    /**
     * Let PHP print true or false, as Twig does.
     */
    private static function untyped(Operand $value): Operand
    {
        return $value->isBoolean() ? $value->untyped() : $value;
    }

    /**
     * Require a value that can have others inside it.
     *
     * @throws UnsupportedExpression
     */
    private static function requireList(Operand $value): Reference
    {
        return in_array($value->kind, [Kind::Unknown, Kind::List], true)
            ? Reference::to($value)
            : throw new UnsupportedExpression;
    }

    /**
     * Require a value that Twig can print.
     *
     * @throws UnsupportedExpression
     */
    private static function requirePrintable(Operand $value): void
    {
        if (in_array($value->kind, [Kind::List, Kind::Unprintable], true)) {
            throw new UnsupportedExpression;
        }
    }
}
