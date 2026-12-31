<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Expressions;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Operand;
use Bjnstnkvc\Mjml\Converter\Translation\Enums\Check;
use Bjnstnkvc\Mjml\Converter\Translation\Enums\Kind;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Formula;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Reference;
use Bjnstnkvc\Mjml\Exceptions\UnsupportedExpression;
use Override;

class NunjucksFilter extends JinjaFilter
{
    /**
     * Filters that work as they do in Jinja.
     */
    private const array SHARED = [
        'abs', 'capitalize', 'first', 'int', 'join', 'last', 'length', 'lower', 'replace', 'sum', 'trim', 'upper',
    ];

    /**
     * Apply a filter to a value.
     *
     * @param  array<int|string, Operand>  $arguments
     *
     * @throws UnsupportedExpression
     */
    #[Override]
    public static function apply(string $name, Operand $value, array $arguments): Operand
    {
        if (! array_is_list($arguments)) {
            throw new UnsupportedExpression;
        }

        if (in_array($name, self::SHARED, true)) {
            return parent::apply($name, $value, $arguments);
        }

        $formula = match ($name) {
            'default', 'd' => self::default($value, $arguments),
            'title' => self::plain($arguments, fn (): Operand => Formula::call('Value::title', Kind::Text, $value, Formula::text(''))),
            'truncate' => self::truncate($value, self::named($arguments, ['length', 'killwords', 'end'])),
            'striptags' => self::plain($arguments, fn (): Operand => Formula::fluent(Formula::fluent($value, 'stripTags'), 'squish')),
            'urlencode' => self::plain($arguments, fn (): Operand => Formula::fluent($value, 'pipe', Formula::text('rawurlencode'))),
            'float' => self::plain($arguments, fn (): ?Operand => self::number('floatval', $value)),
            'round' => self::rounded($value, self::named($arguments, ['precision', 'method'])),
            'reverse' => self::plain($arguments, fn (): Operand => self::changed($value, 'reverse')),
            'batch' => self::batch($value, self::named($arguments, ['size'])),
            'dictsort' => self::plain($arguments, fn (): Operand => self::sorted($value)),
            'groupby' => self::group($value, self::named($arguments, ['attribute'])),
            'selectattr' => self::select($value, self::named($arguments, ['attribute']), Check::Something),
            'rejectattr' => self::select($value, self::named($arguments, ['attribute']), Check::Nothing),
            default => null,
        };

        return $formula ?? throw new UnsupportedExpression;
    }

    /**
     * Give a value something to fall back on.
     *
     * @param  list<Operand>  $arguments
     *
     * @throws UnsupportedExpression
     */
    private static function default(Operand $value, array $arguments): ?Operand
    {
        $arguments = self::named($arguments, ['default', 'boolean']);
        $other = $arguments['default'] ?? Formula::text('');
        $isStrict = ($arguments['boolean'] ?? Formula::boolean(false))->php();

        return match ($isStrict) {
            'true' => Formula::any([$value, $other], Check::Something),
            'false' => Formula::fallback($value, $other),
            default => null,
        };
    }

    /**
     * Cut off a text that is too long.
     *
     * @param  array<string, Operand>  $arguments
     */
    private static function truncate(Operand $value, array $arguments): ?Operand
    {
        $length = $arguments['length'] ?? Formula::number('255');
        $end = $arguments['end'] ?? Formula::text('...');

        return match (($arguments['killwords'] ?? Formula::boolean(false))->php()) {
            'true' => Formula::fluent($value, 'limit', $length, $end),
            'false' => Formula::fluent($value, 'limit', $length, $end, Formula::boolean(true)),
            default => null,
        };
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
            ? Formula::call('array_chunk', Kind::List, Formula::contents(self::items($value)), $size)
            : null;
    }

    /**
     * Sort a dictionary by its keys.
     */
    private static function sorted(Operand $value): Operand
    {
        return Formula::method(self::items($value), 'sortKeysUsing', Kind::List, Formula::text('strcasecmp'));
    }

    /**
     * Group the items of a list by a value.
     *
     * @param  array<string, Operand>  $arguments
     */
    private static function group(Operand $value, array $arguments): ?Operand
    {
        $attribute = $arguments['attribute'] ?? null;

        return $attribute instanceof Operand ? Formula::method(self::items($value), 'groupBy', Kind::List, $attribute) : null;
    }

    /**
     * Select the items with a value that passes a check.
     *
     * @param  array<string, Operand>  $arguments
     */
    private static function select(Operand $value, array $arguments, Check $check): ?Operand
    {
        $attribute = $arguments['attribute'] ?? null;
        $key = $attribute instanceof Formula ? $attribute->text ?? '' : '';

        if (! Reference::accepts($key)) {
            return null;
        }

        $condition = $check->php(Reference::local('item')->get($key));

        return Formula::method(Formula::filter(self::items($value), '$item', $condition, []), 'values', Kind::List);
    }

    /**
     * Change a list with a method, with new keys.
     */
    private static function changed(Operand $value, string $method): Operand
    {
        return Formula::method(Formula::method(self::items($value), $method, Kind::List), 'values', Kind::List);
    }
}
