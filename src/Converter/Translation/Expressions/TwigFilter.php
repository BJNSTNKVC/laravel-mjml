<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Expressions;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Filter;
use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Operand;
use Bjnstnkvc\Mjml\Converter\Translation\Enums\Kind;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Formula;
use Bjnstnkvc\Mjml\Exceptions\UnsupportedExpression;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Override;

class TwigFilter extends Filter
{
    /**
     * Format of a date without one of its own.
     */
    private const string DATE = 'F j, Y H:i';

    /**
     * Apply a filter to a value.
     *
     * @param  array<int|string, Operand>  $arguments
     *
     * @throws UnsupportedExpression
     */
    public static function apply(string $name, Operand $value, array $arguments): Operand
    {
        $arguments = Arr::mapWithKeys($arguments, fn (Operand $argument, int|string $key): array => [
            is_int($key) ? $key : Str::camel($key) => $argument,
        ]);

        $formula = match ($name) {
            'default' => self::default($value, self::named($arguments, ['default'])),
            'upper', 'lower', 'title' => self::plain($arguments, fn (): Operand => self::text("Str::{$name}", $value)),
            'capitalize' => self::plain($arguments, fn (): Operand => self::text('Str::ucfirst', self::text('Str::lower', $value))),
            'trim' => self::trim($value, self::named($arguments, ['characterMask', 'side'])),
            'striptags' => self::text('strip_tags', $value, ...array_values(self::named($arguments, ['allowableTags']))),
            'url_encode' => self::plain($arguments, fn (): Operand => self::text('rawurlencode', $value)),
            'replace' => self::replace($value, self::named($arguments, ['from'])),
            'format' => self::format($value, $arguments),
            'split' => self::split($value, self::named($arguments, ['delimiter', 'limit'])),
            'date' => self::date($value, self::named($arguments, ['format', 'timezone'])),
            'date_modify' => self::modify($value, self::named($arguments, ['modifier'])),
            'number_format' => self::numberFormat($value, self::named($arguments, ['decimal', 'decimalPoint', 'thousandSep'])),
            'abs' => self::plain($arguments, fn (): ?Operand => self::number('abs', $value)),
            'round' => self::round($value, self::named($arguments, ['precision', 'method'])),
            'length' => self::plain($arguments, fn (): Operand => Formula::call('Value::count', Kind::Number, $value)),
            'slice' => self::slice($value, self::named($arguments, ['start', 'length'])),
            'first', 'last' => self::plain($arguments, fn (): Operand => Formula::method(self::items($value), $name, Kind::Unknown)),
            'join' => self::join($value, self::named($arguments, ['glue', 'and'])),
            'keys' => self::plain($arguments, fn (): Operand => self::changed($value, 'keys')),
            'column' => self::column($value, self::named($arguments, ['name', 'index'])),
            'merge' => self::merge($value, $arguments),
            'batch' => self::batch($value, self::named($arguments, ['size'])),
            'reverse' => self::plain($arguments, fn (): Operand => Formula::call('array_reverse', Kind::List, self::all($value))),
            'filter', 'map' => self::callback($value, $name, $arguments),
            'sort' => self::changed($value, 'sort', ...array_values($arguments)),
            'find' => self::single($value, 'first', $arguments),
            'reduce' => self::single($value, 'reduce', $arguments),
            default => null,
        };

        return $formula ?? throw new UnsupportedExpression;
    }

    /**
     * Create the formula of a value as a list.
     */
    public static function all(Operand $value): Operand
    {
        return Formula::contents(self::items($value));
    }

    /**
     * Create the formula of the items in a value.
     */
    #[Override]
    protected static function items(Operand $value): Operand
    {
        return $value instanceof Formula && $value->collection instanceof Operand ? $value->collection : parent::items($value);
    }

    /**
     * Give a value something to fall back on.
     *
     * @param  array<string, Operand>  $arguments
     */
    private static function default(Operand $value, array $arguments): Operand
    {
        $other = $arguments['default'] ?? Formula::text('');

        // Twig also falls back when a value is there but has nothing in it. When there
        // is nothing in the other one either, it makes no difference which of them
        // is used, so the operator that everyone knows from PHP is enough here.
        if (in_array($other->php(), ["''", 'null', 'false', '[]'], true)) {
            return Formula::fallback($value, $other);
        }

        return Formula::choice(Formula::call('Value::isPresent', Kind::Boolean, $value), $value, $other);
    }

    /**
     * Take characters off the ends of a text.
     *
     * @param  array<string, Operand>  $arguments
     */
    private static function trim(Operand $value, array $arguments): ?Operand
    {
        $side = $arguments['side'] ?? Formula::text('both');
        $mask = $arguments['characterMask'] ?? Formula::blank();

        $function = match ($side instanceof Formula ? $side->text : null) {
            'both' => 'trim',
            'left' => 'ltrim',
            'right' => 'rtrim',
            default => null,
        };

        return match (true) {
            $function === null => null,
            $mask->php() === 'null' => self::text($function, $value),
            default => self::text($function, $value, $mask),
        };
    }

    /**
     * Replace several texts by others.
     *
     * @param  array<string, Operand>  $arguments
     */
    private static function replace(Operand $value, array $arguments): ?Operand
    {
        $from = $arguments['from'] ?? null;

        return $from?->kind === Kind::List ? self::text('strtr', $value, $from) : null;
    }

    /**
     * Fill in the values of a format.
     *
     * @param  array<int|string, Operand>  $arguments
     */
    private static function format(Operand $value, array $arguments): ?Operand
    {
        return array_is_list($arguments) ? self::text('sprintf', $value, ...$arguments) : null;
    }

    /**
     * Split a text into a list.
     *
     * @param  array<string, Operand>  $arguments
     */
    private static function split(Operand $value, array $arguments): ?Operand
    {
        $delimiter = $arguments['delimiter'] ?? null;
        $limit = self::given($arguments, 'limit');

        return $delimiter instanceof Formula && ! in_array($delimiter->text, [null, ''], true)
            ? Formula::call('explode', Kind::List, $delimiter, $value, ...$limit)
            : null;
    }

    /**
     * Write a date in a format.
     *
     * @param  array<string, Operand>  $arguments
     */
    private static function date(Operand $value, array $arguments): Operand
    {
        $format = $arguments['format'] ?? Formula::text(self::DATE);
        $timezone = self::given($arguments, 'timezone');

        return Formula::method(self::moment($value, ...$timezone), 'format', Kind::Text, $format);
    }

    /**
     * Move a date forward or back.
     *
     * @param  array<string, Operand>  $arguments
     */
    private static function modify(Operand $value, array $arguments): ?Operand
    {
        $modifier = $arguments['modifier'] ?? null;

        return $modifier instanceof Operand
            ? Formula::method(self::moment($value), 'modify', Kind::Unprintable, $modifier)
            : null;
    }

    /**
     * Write a number with separators.
     *
     * @param  array<string, Operand>  $arguments
     */
    private static function numberFormat(Operand $value, array $arguments): ?Operand
    {
        $all = [
            'decimal' => Formula::number('0'),
            'decimalPoint' => Formula::text('.'),
            'thousandSep' => Formula::text(','),
        ];

        $isGiven = fn (string $name): bool => Arr::exists($arguments, $name);

        // PHP uses the same signs when it gets none, so we will leave out those that the
        // file doesn't give either. One in front of another that it does give has to
        // be written out though, as PHP can only tell them apart by their place.
        $names = Collection::make(array_keys($all))->reverse()->skipUntil($isGiven)->reverse();
        $given = $names->map(fn (string $name): Operand => $arguments[$name] ?? $all[$name])->values()->all();

        return $value->kind->isNumeric() ? self::text('number_format', $value, ...$given) : null;
    }

    /**
     * Round a number, up or down when asked to.
     *
     * @param  array<string, Operand>  $arguments
     */
    private static function round(Operand $value, array $arguments): ?Operand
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
     * Take a part of a text or list.
     *
     * @param  array<string, Operand>  $arguments
     */
    private static function slice(Operand $value, array $arguments): ?Operand
    {
        $start = $arguments['start'] ?? null;
        $length = self::given($arguments, 'length');
        $kind = in_array($value->kind, [Kind::Text, Kind::List], true) ? $value->kind : Kind::Unknown;

        return $start instanceof Operand ? Formula::call('Value::slice', $kind, $value, $start, ...$length) : null;
    }

    /**
     * Join the items of a list into a text.
     *
     * @param  array<string, Operand>  $arguments
     */
    private static function join(Operand $value, array $arguments): Operand
    {
        $glue = $arguments['glue'] ?? Formula::text('');
        $last = self::given($arguments, 'and');

        return Formula::method(self::items($value), 'join', Kind::Text, $glue, ...$last);
    }

    /**
     * Take one value of every item.
     *
     * @param  array<string, Operand>  $arguments
     */
    private static function column(Operand $value, array $arguments): ?Operand
    {
        return Arr::exists($arguments, 'name') ? self::changed($value, 'pluck', ...array_values($arguments)) : null;
    }

    /**
     * Add the items of another list.
     *
     * @param  array<int|string, Operand>  $arguments
     */
    private static function merge(Operand $value, array $arguments): ?Operand
    {
        return array_keys($arguments) === [0] ? self::changed($value, 'merge', $arguments[0]) : null;
    }

    /**
     * Split a list into lists of the same size.
     *
     * @param  array<string, Operand>  $arguments
     */
    private static function batch(Operand $value, array $arguments): ?Operand
    {
        $size = $arguments['size'] ?? null;

        return $size instanceof Operand
            ? Formula::call('array_chunk', Kind::List, self::all($value), $size, Formula::boolean(true))
            : null;
    }

    /**
     * Change a list with a function.
     *
     * @param  array<int|string, Operand>  $arguments
     */
    private static function callback(Operand $value, string $method, array $arguments): ?Operand
    {
        return array_keys($arguments) === [0] ? self::changed($value, $method, $arguments[0]) : null;
    }

    /**
     * Get one value out of a list with a function.
     *
     * @param  array<int|string, Operand>  $arguments
     */
    private static function single(Operand $value, string $method, array $arguments): ?Operand
    {
        return $arguments === [] ? null : Formula::method(self::items($value), $method, Kind::Unknown, ...array_values($arguments));
    }

    /**
     * Create the formula of a list that a method changes.
     */
    private static function changed(Operand $value, string $method, Operand ...$arguments): Operand
    {
        return Formula::contents(Formula::method(self::items($value), $method, Kind::List, ...$arguments));
    }

    /**
     * List an argument, when the filter got it.
     *
     * @param  array<string, Operand>  $arguments
     * @return list<Operand>
     */
    private static function given(array $arguments, string $name): array
    {
        return Arr::exists($arguments, $name) ? [$arguments[$name]] : [];
    }

    /**
     * Create the formula of a function that gives a text.
     */
    private static function text(string $function, Operand $value, Operand ...$arguments): Operand
    {
        return Formula::call($function, Kind::Text, $value, ...$arguments);
    }

    /**
     * Create the formula of a date.
     */
    private static function moment(Operand $value, Operand ...$timezone): Operand
    {
        return Formula::call('Value::date', Kind::Unprintable, $value, ...$timezone);
    }
}
