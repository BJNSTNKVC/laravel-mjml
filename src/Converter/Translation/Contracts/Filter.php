<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Contracts;

use Bjnstnkvc\Mjml\Converter\Translation\Enums\Kind;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Formula;
use Bjnstnkvc\Mjml\Exceptions\UnsupportedExpression;

abstract class Filter
{
    /**
     * Apply a filter to a value.
     *
     * @param  array<int|string, Operand>  $arguments
     *
     * @throws UnsupportedExpression
     */
    abstract public static function apply(string $name, Operand $value, array $arguments): Operand;

    /**
     * Create the formula of the items in a value.
     */
    protected static function items(Operand $value): Operand
    {
        return Formula::call('Value::items', Kind::List, $value);
    }

    /**
     * Create the formula of a function for numbers.
     */
    protected static function number(string $function, Operand $value, Operand ...$arguments): ?Operand
    {
        return $value->kind->isNumeric() ? Formula::call($function, Kind::Number, $value, ...$arguments) : null;
    }

    /**
     * Round a number, up or down when asked to.
     *
     * @param  array<string, Operand>  $arguments
     */
    protected static function rounded(Operand $value, array $arguments): ?Operand
    {
        $method = $arguments['method'] ?? Formula::text('common');
        $precision = $arguments['precision'] ?? Formula::number('0');
        $isWhole = $precision->php() === '0';

        return match ($method instanceof Formula ? $method->text : null) {
            'common' => $isWhole ? self::number('round', $value) : self::number('round', $value, $precision),
            'ceil' => $isWhole ? self::number('ceil', $value) : null,
            'floor' => $isWhole ? self::number('floor', $value) : null,
            default => null,
        };
    }

    /**
     * Create a formula, unless its filter got any arguments.
     *
     * @param  array<int|string, Operand>  $arguments
     * @param  callable(): (Operand|null)  $create
     */
    protected static function plain(array $arguments, callable $create): ?Operand
    {
        return $arguments === [] ? $create() : null;
    }

    /**
     * Give arguments the names that belong to their places.
     *
     * @param  array<int|string, Operand>  $arguments
     * @param  list<string>  $names
     * @return array<string, Operand>
     *
     * @throws UnsupportedExpression
     */
    protected static function named(array $arguments, array $names): array
    {
        $named = [];

        foreach ($arguments as $key => $argument) {
            $name = is_int($key) ? $names[$key] ?? '' : $key;

            if (! in_array($name, $names, true)) {
                throw new UnsupportedExpression;
            }

            $named[$name] = $argument;
        }

        return $named;
    }
}
