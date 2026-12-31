<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Contracts;

use Bjnstnkvc\Mjml\Converter\Translation\Enums\Kind;
use Bjnstnkvc\Mjml\Converter\Translation\Expressions\Tokens;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Formula;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Reference;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Scope;
use Bjnstnkvc\Mjml\Exceptions\UnsupportedExpression;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

abstract readonly class Expression
{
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
        protected Tokens $tokens,
        protected Scope $scope,
    ) {
        //
    }

    /**
     * Read a value, or the choice between two.
     *
     * @throws UnsupportedExpression
     */
    abstract public function value(): Operand;

    /**
     * Read a value that a condition checks.
     *
     * @throws UnsupportedExpression
     */
    public function condition(): Operand
    {
        return $this->value();
    }

    /**
     * Read a value that an assignment gives a name.
     *
     * @throws UnsupportedExpression
     */
    public function assigned(): Operand
    {
        return $this->value();
    }

    /**
     * Read the text that a token between quotes stands for.
     *
     * @throws UnsupportedExpression
     */
    protected static function text(string $token): string
    {
        $text = Str::substr($token, 1, -1);

        // Languages read a few more of these, such as those with the number of a letter.
        // They hardly ever turn up in an email, so we will leave them to the people
        // who convert the file rather than try to work out what each could mean.
        if (Str::isMatch('~(?<!\\\\)(?:\\\\\\\\)*+\\\\[^\\\\\'"nrt]~', $text)) {
            throw new UnsupportedExpression;
        }

        return strtr($text, self::ESCAPES);
    }

    /**
     * Read the rest of a value between brackets.
     *
     * @throws UnsupportedExpression
     */
    protected function group(): Operand
    {
        $value = $this->value();

        $this->tokens->expect(')');

        return $value;
    }

    /**
     * Read values with commas between them, up to a sign.
     *
     * @return list<Operand>
     *
     * @throws UnsupportedExpression
     */
    protected function values(string $end): array
    {
        return $this->sequence($end, fn (): Operand => $this->value());
    }

    /**
     * Read anything with commas between, up to a sign.
     *
     * @template T
     *
     * @param  callable(): T  $read  Reads one of them.
     * @return list<T>
     *
     * @throws UnsupportedExpression
     */
    protected function sequence(string $end, callable $read): array
    {
        $items = [];

        while (! $this->tokens->skip($end)) {
            if ($items !== []) {
                $this->tokens->expect(',');
            }

            if (! $this->tokens->follow($end)) {
                $items[] = $read();
            }
        }

        return $items;
    }

    /**
     * Read the arguments of a filter, by name or place.
     *
     * @param  list<string>  $signs  Signs that can follow a name.
     * @return array<int|string, Operand>
     *
     * @throws UnsupportedExpression
     */
    protected function arguments(array $signs = ['=']): array
    {
        if (! $this->tokens->skip('(')) {
            return [];
        }

        $arguments = [];

        while (! $this->tokens->skip(')')) {
            if ($arguments !== []) {
                $this->tokens->expect(',');
            }

            $isNamed = in_array($this->tokens->next(1), $signs, true);
            $name = $isNamed ? $this->tokens->takeName() : null;

            if ($name === null) {
                $arguments[] = $this->value();
            } else {
                $this->tokens->take();

                $arguments[$name] = $this->value();
            }
        }

        return $arguments;
    }

    /**
     * Find what is known about a loop around.
     *
     * @param  int  $levels  Number of loops to go up.
     */
    protected function progress(string $name, int $levels = 0): ?Operand
    {
        return match ($name) {
            'index' => $this->scope->progress('iteration', $levels),
            'index0' => $this->scope->progress('index', $levels),
            'revindex' => $this->remaining($levels),
            'revindex0' => $this->scope->progress('remaining', $levels),
            'first' => $this->scope->progress('first', $levels, isBoolean: true),
            'last' => $this->scope->progress('last', $levels, isBoolean: true),
            'length' => $this->scope->progress('count', $levels),
            default => null,
        };
    }

    /**
     * Follow a key from a value.
     *
     * @throws UnsupportedExpression
     */
    protected static function follow(Reference $value, string $key): Reference
    {
        return Reference::accepts($key) ? $value->get($key) : throw new UnsupportedExpression;
    }

    /**
     * Compare what is left of a division with zero.
     *
     * @throws UnsupportedExpression
     */
    protected static function remainder(Operand $value, Operand $divisor, string $operator): Operand
    {
        self::requireNumbers($value, $divisor);

        $remainder = Formula::operation($value, '%', $divisor, Kind::Number);

        return Formula::operation($remainder, $operator, Formula::number('0'), Kind::Boolean);
    }

    /**
     * Require values that can be numbers.
     *
     * @throws UnsupportedExpression
     */
    protected static function requireNumbers(Operand ...$values): void
    {
        if (Arr::first($values, fn (Operand $value): bool => ! $value->kind->isNumeric()) !== null) {
            throw new UnsupportedExpression;
        }
    }

    /**
     * Count the items of a loop from this one on.
     */
    private function remaining(int $levels): ?Operand
    {
        $remaining = $this->scope->progress('remaining', $levels);

        return $remaining instanceof Reference
            ? Formula::operation($remaining, '+', Formula::number('1'), Kind::Number)
            : null;
    }
}
