<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Expressions;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Operand;
use Bjnstnkvc\Mjml\Converter\Translation\Enums\Kind;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Formula;
use Bjnstnkvc\Mjml\Exceptions\UnsupportedExpression;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class JinjaFilter
{
    /**
     * Pattern of format parts that PHP and Python read alike.
     */
    private const string FORMAT = '%(?:%|s|(?:0?[1-9]\d?)?d|(?:0?[1-9]\d?)?(?:\.\d{1,2})?f)';

    /**
     * Apply a filter to a value.
     *
     * @param  array<int|string, Operand>  $arguments
     *
     * @throws UnsupportedExpression
     */
    public static function apply(string $name, Operand $value, array $arguments): Operand
    {
        $formula = match ($name) {
            'default', 'd' => self::default($value, $arguments),
            'length', 'count' => self::plain($arguments, fn (): Operand => Formula::call('Value::count', Kind::Number, $value)),
            'upper', 'lower', 'trim' => self::plain($arguments, fn (): Operand => Formula::fluent($value, $name)),
            'title' => self::plain($arguments, fn (): Operand => Formula::call('Value::title', Kind::Text, $value)),
            'capitalize' => self::plain($arguments, fn (): Operand => Formula::fluent(Formula::fluent($value, 'lower'), 'ucfirst')),
            'replace' => self::replace($value, $arguments),
            'urlencode' => self::plain($arguments, fn (): Operand => self::urlencode($value)),
            'first', 'last' => self::plain($arguments, fn (): Operand => Formula::method(self::items($value), $name, Kind::Unknown)),
            'join' => self::join($value, self::named($arguments, ['d', 'attribute'])),
            'sum' => self::sum($value, self::named($arguments, ['attribute'])),
            'abs' => self::plain($arguments, fn (): ?Operand => self::number('abs', $value)),
            'int' => self::plain($arguments, fn (): ?Operand => self::number('intval', $value)),
            'round' => self::number('Value::round', $value, ...array_values(self::named($arguments, ['precision']))),
            'format' => self::format($value, $arguments),
            default => null,
        };

        return $formula ?? throw new UnsupportedExpression;
    }

    /**
     * Fill in the values of a format.
     *
     * @param  array<int|string, Operand>  $arguments
     *
     * @throws UnsupportedExpression
     */
    public static function format(Operand $format, array $arguments): Operand
    {
        $text = $format instanceof Formula ? $format->text ?? '' : '';
        $parts = Str::matchAll('~'.self::FORMAT.'~', $text)->reject(fn (string $part): bool => $part === '%%')->values();

        $isReadable = Str::doesntContain(Str::replaceMatches('~'.self::FORMAT.'~', '', $text) ?? '%', '%');
        $isComplete = $parts->isNotEmpty() && array_keys($arguments) === $parts->keys()->all();

        if (! $isReadable || ! $isComplete) {
            throw new UnsupportedExpression;
        }

        foreach ($parts as $index => $part) {
            $isNumber = $part === '%s' || $arguments[$index]->kind->isNumeric();

            if (! $isNumber || $arguments[$index]->isUnprintable()) {
                throw new UnsupportedExpression;
            }
        }

        // PHP writes the decimals of a lowercase "f" with the sign of the language that
        // the server is set to, which is a comma in some of them. An uppercase one
        // always gives a point, and that is what Python does wherever it runs.
        $php = Str::replaceMatches('~%%(*SKIP)(*F)|(%[\d.]*+)f~', '$1F', $text);

        return Formula::call('sprintf', Kind::Text, Formula::text($php ?? $text), ...$arguments);
    }

    /**
     * Give a value something to fall back on.
     *
     * @param  array<int|string, Operand>  $arguments
     *
     * @throws UnsupportedExpression
     */
    private static function default(Operand $value, array $arguments): Operand
    {
        $arguments = self::named($arguments, ['default_value', 'boolean']);
        $other = $arguments['default_value'] ?? Formula::text('');
        $isStrict = ($arguments['boolean'] ?? Formula::boolean(false))->php();

        return match ($isStrict) {
            'true' => Formula::any([$value, $other]),
            'false' => Formula::fallback($value, $other),
            default => throw new UnsupportedExpression,
        };
    }

    /**
     * Replace one text by another.
     *
     * @param  array<int|string, Operand>  $arguments
     */
    private static function replace(Operand $value, array $arguments): ?Operand
    {
        if (array_keys($arguments) !== [0, 1]) {
            return null;
        }

        [$search, $replacement] = $arguments;

        // Python puts the replacement around every letter when there is nothing to look
        // for, while PHP leaves the text alone. Nobody writes that on purpose, so it
        // is better to point it out than to quietly give another result for it.
        $isEmpty = $search instanceof Formula && $search->text === '';

        return $isEmpty ? null : Formula::fluent($value, 'replace', $search, $replacement);
    }

    /**
     * Write a value so that it fits in an address.
     */
    private static function urlencode(Operand $value): Operand
    {
        $encoded = Formula::fluent($value, 'pipe', Formula::text('rawurlencode'));

        return Formula::fluent($encoded, 'replace', Formula::text('%2F'), Formula::text('/'));
    }

    /**
     * Join the items of a list into a text.
     *
     * @param  array<string, Operand>  $arguments
     */
    private static function join(Operand $value, array $arguments): Operand
    {
        $items = self::items($value);

        if (Arr::exists($arguments, 'attribute')) {
            $items = Formula::method($items, 'pluck', Kind::List, $arguments['attribute']);
        }

        return Formula::method($items, 'implode', Kind::Text, $arguments['d'] ?? Formula::text(''));
    }

    /**
     * Add up the items of a list.
     *
     * @param  array<string, Operand>  $arguments
     */
    private static function sum(Operand $value, array $arguments): Operand
    {
        return Formula::method(self::items($value), 'sum', Kind::Number, ...array_values($arguments));
    }

    /**
     * Create the formula of the items in a value.
     */
    private static function items(Operand $value): Operand
    {
        return Formula::call('Value::items', Kind::List, $value);
    }

    /**
     * Create the formula of a function for numbers.
     */
    private static function number(string $function, Operand $value, Operand ...$arguments): ?Operand
    {
        return $value->kind->isNumeric() ? Formula::call($function, Kind::Number, $value, ...$arguments) : null;
    }

    /**
     * Create a formula, unless its filter got any arguments.
     *
     * @param  array<int|string, Operand>  $arguments
     * @param  callable(): (Operand|null)  $create
     */
    private static function plain(array $arguments, callable $create): ?Operand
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
    private static function named(array $arguments, array $names): array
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
