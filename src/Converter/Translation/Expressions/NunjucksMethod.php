<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Expressions;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Filter;
use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Operand;
use Bjnstnkvc\Mjml\Converter\Translation\Enums\Kind;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Formula;
use Bjnstnkvc\Mjml\Exceptions\UnsupportedExpression;

class NunjucksMethod extends Filter
{
    /**
     * Call a method of JavaScript on a value.
     *
     * @param  array<int|string, Operand>  $arguments
     *
     * @throws UnsupportedExpression
     */
    public static function apply(string $name, Operand $value, array $arguments): Operand
    {
        $formula = match ($name) {
            'toFixed' => self::fixed($value, self::named($arguments, ['digits'])),
            'toUpperCase' => self::plain($arguments, fn (): Operand => Formula::fluent($value, 'upper')),
            'toLowerCase' => self::plain($arguments, fn (): Operand => Formula::fluent($value, 'lower')),
            'trim' => self::plain($arguments, fn (): Operand => Formula::fluent($value, 'trim')),
            'startsWith', 'endsWith' => self::compare($value, $name, self::named($arguments, ['text'])),
            'includes' => self::includes($value, self::named($arguments, ['item'])),
            'join' => self::join($value, self::named($arguments, ['separator'])),
            'split' => self::split($value, self::named($arguments, ['separator'])),
            'slice' => self::slice($value, self::named($arguments, ['start', 'end'])),
            default => null,
        };

        return $formula ?? throw new UnsupportedExpression;
    }

    /**
     * Write a number with a number of decimals.
     *
     * @param  array<string, Operand>  $arguments
     */
    private static function fixed(Operand $value, array $arguments): ?Operand
    {
        $digits = $arguments['digits'] ?? Formula::number('0');

        return $value->kind->isNumeric()
            ? Formula::call('number_format', Kind::Text, $value, $digits, Formula::text('.'), Formula::text(''))
            : null;
    }

    /**
     * Compare the start or end of a text with another.
     *
     * @param  array<string, Operand>  $arguments
     */
    private static function compare(Operand $value, string $method, array $arguments): ?Operand
    {
        $text = self::written($arguments['text'] ?? null);

        return $text instanceof Formula ? Formula::call("Str::{$method}", Kind::Boolean, $value, $text) : null;
    }

    /**
     * Look for a value in a list or text.
     *
     * @param  array<string, Operand>  $arguments
     */
    private static function includes(Operand $value, array $arguments): ?Operand
    {
        $item = $arguments['item'] ?? null;

        return $item instanceof Operand ? Formula::call('Value::contains', Kind::Boolean, $value, $item) : null;
    }

    /**
     * Join the items of a list into a text.
     *
     * @param  array<string, Operand>  $arguments
     */
    private static function join(Operand $value, array $arguments): Operand
    {
        return Formula::method(self::items($value), 'implode', Kind::Text, $arguments['separator'] ?? Formula::text(','));
    }

    /**
     * Split a text into a list.
     *
     * @param  array<string, Operand>  $arguments
     */
    private static function split(Operand $value, array $arguments): ?Operand
    {
        $separator = self::written($arguments['separator'] ?? null);

        return $separator instanceof Formula ? Formula::call('explode', Kind::List, $separator, $value) : null;
    }

    /**
     * Take a part of a text or list.
     *
     * @param  array<string, Operand>  $arguments
     */
    private static function slice(Operand $value, array $arguments): ?Operand
    {
        $start = $arguments['start'] ?? Formula::number('0');
        $kind = in_array($value->kind, [Kind::Text, Kind::List], true) ? $value->kind : Kind::Unknown;

        if (! isset($arguments['end'])) {
            return Formula::call('Value::slice', $kind, $value, $start);
        }

        $end = $arguments['end'];

        // JavaScript takes the place where a part ends, and PHP the length of it. That
        // can only be worked out up front when both places are written in the file
        // and are counted from the start, which is what nearly all of them do.
        $isWritten = $start instanceof Formula && $end instanceof Formula && ctype_digit($start->text ?? '') && ctype_digit($end->text ?? '');

        if (! $isWritten || $start->kind !== Kind::Number || $end->kind !== Kind::Number) {
            return null;
        }

        $length = max(0, (int) $end->text - (int) $start->text);

        return Formula::call('Value::slice', $kind, $value, $start, Formula::number((string) $length));
    }

    /**
     * Require a text that is written in the file.
     */
    private static function written(?Operand $text): ?Formula
    {
        return $text instanceof Formula && $text->kind === Kind::Text && ! in_array($text->text, [null, ''], true) ? $text : null;
    }
}
