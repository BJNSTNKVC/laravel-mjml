<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Css;

class Declaration
{
    /**
     * Pattern of a declaration.
     */
    private const string PATTERN = '~^(?<name>[^\s:{}]+)\s*:\s*(?<value>[^{}]+?)\s*(?<important>!\s*important)?$~Dis';

    /**
     * Create a new declaration.
     *
     * @param  string  $name  Property it sets.
     * @param  string  $value  Value of the property.
     * @param  list<int>  $weight  Numbers that decide which declaration counts, most important first.
     */
    private function __construct(
        public readonly string $name,
        public readonly string $value,
        public readonly array $weight,
    ) {
        //
    }

    /**
     * Read the declarations of a rule.
     *
     * @return list<self>
     */
    public static function ofRule(string $css, Specificity $specificity, int $order): array
    {
        return self::parse($css, 0, [...$specificity->toArray(), $order]);
    }

    /**
     * Read the declarations of an inline style.
     *
     * @return list<self>
     */
    public static function ofAttribute(string $css): array
    {
        return self::parse($css, 1, [0, 0, 0, 0]);
    }

    /**
     * Read declarations, ignoring what isn't one.
     *
     * @param  list<int>  $weight
     * @return list<self>
     */
    private static function parse(string $css, int $origin, array $weight): array
    {
        $declarations = [];

        foreach (Syntax::split($css, ';') as $index => $piece) {
            if (preg_match(self::PATTERN, $piece, $matches) !== 1) {
                continue;
            }

            // An important rule goes before an inline style, which in turn goes before
            // any other rule. Adding two for the important ones puts them all in the
            // right order, with the important ones of the inline style on top.
            $importance = isset($matches['important']) ? $origin + 2 : $origin;

            $declarations[] = new self($matches['name'], $matches['value'], [$importance, ...$weight, $index]);
        }

        return $declarations;
    }
}
