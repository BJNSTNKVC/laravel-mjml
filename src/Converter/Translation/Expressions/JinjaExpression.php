<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Expressions;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Expression;
use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Operand;
use Bjnstnkvc\Mjml\Converter\Translation\Enums\Kind;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Formula;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Reference;
use Bjnstnkvc\Mjml\Exceptions\UnsupportedExpression;

readonly class JinjaExpression extends Expression
{
    /**
     * Words that are never the name of a value.
     */
    private const array KEYWORDS = ['and', 'or', 'not', 'if', 'else', 'in', 'is'];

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
     * Read the rest of what Jinja tells about a loop.
     *
     * @throws UnsupportedExpression
     */
    private function loop(): Operand
    {
        $this->tokens->expect('.');

        $name = $this->tokens->takeName();
        $value = $name === 'cycle' ? $this->cycle() : $this->progress($name);

        return $value ?? throw new UnsupportedExpression;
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
}
