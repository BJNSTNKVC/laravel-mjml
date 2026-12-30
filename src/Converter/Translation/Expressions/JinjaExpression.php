<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Expressions;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Operand;
use Bjnstnkvc\Mjml\Converter\Translation\Enums\Kind;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Formula;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Reference;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Scope;
use Bjnstnkvc\Mjml\Exceptions\UnsupportedExpression;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

readonly class JinjaExpression
{
    /**
     * Words that are never the name of a value.
     */
    private const array KEYWORDS = ['and', 'or', 'not', 'if', 'else', 'in', 'is'];

    /**
     * Characters that a text writes with a backslash.
     */
    private const array ESCAPES = [
        '\\\\' => '\\',
        "\\'" => "'",
        '\\"' => '"',
        '\\n' => "\n",
        '\\r' => "\r",
        '\\t' => "\t",
    ];

    /**
     * Create a new expression instance.
     *
     * @param  Tokens  $tokens  Tokens it reads, which are gone afterwards.
     * @param  Scope  $scope  Scope of the names in it.
     */
    public function __construct(
        private Tokens $tokens,
        private Scope $scope,
    ) {
        //
    }

    /**
     * Read a value, or the choice between two.
     *
     * @throws UnsupportedExpression
     */
    public function value(): Operand
    {
        $value = $this->either();

        while ($this->tokens->skip('if')) {
            $condition = $this->either();
            $other = $this->tokens->skip('else') ? $this->value() : Formula::blank();
            $value = Formula::choice($condition, $value, $other);
        }

        return $value;
    }

    /**
     * Read values with "or" between them.
     *
     * @throws UnsupportedExpression
     */
    public function either(): Operand
    {
        $values = [$this->both()];

        while ($this->tokens->skip('or')) {
            $values[] = $this->both();
        }

        return Formula::any($values);
    }

    /**
     * Read a value with its filters and tests.
     *
     * @throws UnsupportedExpression
     */
    public function filtered(): Operand
    {
        $value = $this->signed();

        while (($sign = $this->tokens->takeOneOf('|', 'is')) !== null) {
            $value = $sign === '|' ? $this->filter($value) : $this->test($value);
        }

        return $value;
    }

    /**
     * Read a value whose keys and items a loop takes.
     *
     * @throws UnsupportedExpression
     */
    public function pairs(): Operand
    {
        $value = $this->path();

        if (! $this->tokens->skip('.', 'items', '(', ')') && ! $this->tokens->skip('|', 'items')) {
            throw new UnsupportedExpression;
        }

        return $value;
    }

    /**
     * Read the text that a token between quotes stands for.
     *
     * @throws UnsupportedExpression
     */
    public static function text(string $token): string
    {
        $text = Str::substr($token, 1, -1);

        // Python reads a few more of these, such as those with the number of a letter.
        // They hardly ever turn up in an email, so we will leave them to the people
        // who convert the file rather than try to work out what each could mean.
        if (Str::isMatch('~(?<!\\\\)(?:\\\\\\\\)*+\\\\[^\\\\\'"nrt]~', $text)) {
            throw new UnsupportedExpression;
        }

        return strtr($text, self::ESCAPES);
    }

    /**
     * Read values with "and" between them.
     *
     * @throws UnsupportedExpression
     */
    private function both(): Operand
    {
        $values = [$this->negated()];

        while ($this->tokens->skip('and')) {
            $values[] = $this->negated();
        }

        return Formula::all($values);
    }

    /**
     * Read a value with or without "not" in front.
     *
     * @throws UnsupportedExpression
     */
    private function negated(): Operand
    {
        return $this->tokens->skip('not') ? Formula::not($this->negated()) : $this->compared();
    }

    /**
     * Read a value, or the comparison of two.
     *
     * @throws UnsupportedExpression
     */
    private function compared(): Operand
    {
        $value = $this->sum();
        $operator = $this->tokens->skip('not', 'in') ? 'not in' : $this->tokens->takeOneOf('==', '!=', '<', '<=', '>', '>=', 'in');

        if ($operator === null) {
            return $value;
        }

        $other = $this->sum();

        return match ($operator) {
            '==' => self::equals($value, $other),
            '!=' => Formula::not(self::equals($value, $other)),
            'in' => self::contains($other, $value),
            'not in' => Formula::not(self::contains($other, $value)),
            default => Formula::operation($value, $operator, $other, Kind::Boolean),
        };
    }

    /**
     * Read values with a plus or minus between them.
     *
     * @throws UnsupportedExpression
     */
    private function sum(): Operand
    {
        $value = $this->joined();

        while (($operator = $this->tokens->takeOneOf('+', '-')) !== null) {
            $other = $this->joined();
            $hasText = $operator === '+' && ($value->kind === Kind::Text || $other->kind === Kind::Text);

            $value = $hasText ? self::join($value, $other) : self::calculate($value, $operator, $other);
        }

        return $value;
    }

    /**
     * Read values that are joined into a text.
     *
     * @throws UnsupportedExpression
     */
    private function joined(): Operand
    {
        $value = $this->product();

        while ($this->tokens->skip('~')) {
            $value = self::join($value, $this->product());
        }

        return $value;
    }

    /**
     * Read values that are multiplied or divided.
     *
     * @throws UnsupportedExpression
     */
    private function product(): Operand
    {
        $value = $this->filtered();

        while (($operator = $this->tokens->takeOneOf('*', '/', '%')) !== null) {
            $other = $this->filtered();
            $isFormat = $operator === '%' && $value->kind === Kind::Text;

            $value = $isFormat ? JinjaFilter::format($value, [$other]) : self::calculate($value, $operator, $other);
        }

        return $value;
    }

    /**
     * Read a value with or without a sign in front.
     *
     * @throws UnsupportedExpression
     */
    private function signed(): Operand
    {
        if (! $this->tokens->skip('-')) {
            return $this->path();
        }

        $value = $this->signed();

        self::requireNumbers($value);

        return Formula::negative($value);
    }

    /**
     * Read a value and the path that follows it.
     *
     * @throws UnsupportedExpression
     */
    private function path(): Operand
    {
        $value = $this->primary();

        while (! $this->tokens->follow('.', 'items', '(')) {
            $isKey = $this->tokens->skip('.');

            if (! $isKey && ! $this->tokens->skip('[')) {
                break;
            }

            if (! $value instanceof Reference || ! in_array($value->kind, [Kind::Unknown, Kind::List], true)) {
                throw new UnsupportedExpression;
            }

            $value = $isKey ? self::follow($value, $this->tokens->take()) : $this->subscript($value);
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
            $token === 'loop' => $this->loop(),
            in_array($token, ['true', 'True'], true) => Formula::boolean(true),
            in_array($token, ['false', 'False'], true) => Formula::boolean(false),
            in_array($token, ['none', 'None'], true) => Formula::nothing(),
            Tokens::isQuoted($token) => Formula::text(self::text($token)),
            Tokens::isNumber($token) => Formula::number($token),
            in_array($token, self::KEYWORDS, true), ! Tokens::isName($token) => throw new UnsupportedExpression,
            default => $this->scope->find($token) ?? throw new UnsupportedExpression,
        };
    }

    /**
     * Read the rest of a value between brackets.
     *
     * @throws UnsupportedExpression
     */
    private function group(): Operand
    {
        $value = $this->value();

        $this->tokens->expect(')');

        return $value;
    }

    /**
     * Read the rest of what Jinja tells about a loop.
     *
     * @throws UnsupportedExpression
     */
    private function loop(): Operand
    {
        $this->tokens->expect('.');

        $value = match ($this->tokens->takeName()) {
            'index' => $this->scope->progress('iteration'),
            'index0' => $this->scope->progress('index'),
            'revindex' => $this->remaining(),
            'revindex0' => $this->scope->progress('remaining'),
            'first' => $this->scope->progress('first', isBoolean: true),
            'last' => $this->scope->progress('last', isBoolean: true),
            'length' => $this->scope->progress('count'),
            'cycle' => $this->cycle(),
            default => null,
        };

        return $value ?? throw new UnsupportedExpression;
    }

    /**
     * Count the items of a loop from this one on.
     */
    private function remaining(): ?Operand
    {
        $remaining = $this->scope->progress('remaining');

        return $remaining instanceof Reference
            ? Formula::operation($remaining, '+', Formula::number('1'), Kind::Number)
            : null;
    }

    /**
     * Read the values that take turns in a loop.
     *
     * @throws UnsupportedExpression
     */
    private function cycle(): ?Operand
    {
        $this->tokens->expect('(');

        $index = $this->scope->progress('index');
        $values = $this->values(')');

        return $index instanceof Reference && $values !== [] ? Formula::cycle($index, $values) : null;
    }

    /**
     * Read a key between square brackets.
     *
     * @throws UnsupportedExpression
     */
    private function subscript(Reference $value): Reference
    {
        $token = $this->tokens->next() ?? '';

        if (Tokens::isQuoted($token) || Tokens::isNumber($token)) {
            $key = $this->tokens->take();

            $this->tokens->expect(']');

            return self::follow($value, Tokens::isQuoted($key) ? self::text($key) : $key);
        }

        $key = $this->value();

        $this->tokens->expect(']');

        return $key instanceof Reference ? $value->lookup($key) : throw new UnsupportedExpression;
    }

    /**
     * Follow a key from a value.
     *
     * @throws UnsupportedExpression
     */
    private static function follow(Reference $value, string $key): Reference
    {
        return Reference::accepts($key) ? $value->get($key) : throw new UnsupportedExpression;
    }

    /**
     * Read values with commas between them, up to a sign.
     *
     * @return list<Operand>
     *
     * @throws UnsupportedExpression
     */
    private function values(string $end): array
    {
        $values = [];

        while (! $this->tokens->skip($end)) {
            if ($values !== []) {
                $this->tokens->expect(',');
            }

            if (! $this->tokens->follow($end)) {
                $values[] = $this->value();
            }
        }

        return $values;
    }

    /**
     * Read the arguments of a filter, by name or place.
     *
     * @return array<int|string, Operand>
     *
     * @throws UnsupportedExpression
     */
    private function arguments(): array
    {
        if (! $this->tokens->skip('(')) {
            return [];
        }

        $arguments = [];

        while (! $this->tokens->skip(')')) {
            if ($arguments !== []) {
                $this->tokens->expect(',');
            }

            $name = $this->tokens->next() ?? '';

            if ($this->tokens->skip($name, '=')) {
                $arguments[$name] = $this->value();
            } else {
                $arguments[] = $this->value();
            }
        }

        return $arguments;
    }

    /**
     * Read a filter and apply it to a value.
     *
     * @throws UnsupportedExpression
     */
    private function filter(Operand $value): Operand
    {
        $name = $this->tokens->takeName();

        return JinjaFilter::apply($name, $value, $this->arguments());
    }

    /**
     * Read a test and apply it to a value.
     *
     * @throws UnsupportedExpression
     */
    private function test(Operand $value): Operand
    {
        [$same, $different] = $this->tokens->skip('not') ? ['!==', '==='] : ['===', '!=='];

        return match ($this->tokens->takeName()) {
            'defined' => Formula::operation($value, $different, Formula::nothing(), Kind::Boolean),
            'undefined', 'none' => Formula::operation($value, $same, Formula::nothing(), Kind::Boolean),
            'odd' => self::remainder($value, Formula::number('2'), $different),
            'even' => self::remainder($value, Formula::number('2'), $same),
            'divisibleby' => self::remainder($value, $this->path(), $same),
            default => throw new UnsupportedExpression,
        };
    }

    /**
     * Compare what is left of a division with zero.
     *
     * @throws UnsupportedExpression
     */
    private static function remainder(Operand $value, Operand $divisor, string $operator): Operand
    {
        self::requireNumbers($value, $divisor);

        $remainder = Formula::operation($value, '%', $divisor, Kind::Number);

        return Formula::operation($remainder, $operator, Formula::number('0'), Kind::Boolean);
    }

    /**
     * Compare two values.
     */
    private static function equals(Operand $value, Operand $other): Operand
    {
        return Formula::call('Value::equals', Kind::Boolean, $value, $other);
    }

    /**
     * Look for a value in another one.
     */
    private static function contains(Operand $value, Operand $item): Operand
    {
        return Formula::call('Value::contains', Kind::Boolean, $value, $item);
    }

    /**
     * Join two values into a text.
     *
     * @throws UnsupportedExpression
     */
    private static function join(Operand $value, Operand $other): Operand
    {
        if ($value->isUnprintable() || $other->isUnprintable()) {
            throw new UnsupportedExpression;
        }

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

        return $operator === '%'
            ? Formula::call('Value::remainder', Kind::Number, $value, $other)
            : Formula::operation($value, $operator, $other, Kind::Number);
    }

    /**
     * Require values that can be numbers.
     *
     * @throws UnsupportedExpression
     */
    private static function requireNumbers(Operand ...$values): void
    {
        if (Arr::first($values, fn (Operand $value): bool => ! $value->kind->isNumeric()) !== null) {
            throw new UnsupportedExpression;
        }
    }
}
