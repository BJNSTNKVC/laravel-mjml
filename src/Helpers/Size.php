<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Helpers;

readonly class Size
{
    /**
     * Create a new size instance.
     *
     * @param  float  $value  Number in front of the unit.
     * @param  string  $unit  Unit after the number.
     */
    public function __construct(
        public float $value,
        public string $unit,
    ) {
        //
    }

    /**
     * Read a size, dropping decimals unless a percentage keeps them.
     */
    public static function parse(string $size, bool $decimals = false): self
    {
        preg_match('~[\d.,]*(\D*)$~D', $size, $matches);

        $unit = ($matches[1] ?? '') ?: 'px';

        return new self($decimals && $unit === '%' ? (float) $size : (int) $size, $unit);
    }
}
