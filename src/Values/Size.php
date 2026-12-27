<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Values;

use Bjnstnkvc\Mjml\Enums\Unit;
use Bjnstnkvc\Mjml\Helpers\Number;
use Illuminate\Support\Str;

readonly class Size
{
    /**
     * Create a new size instance.
     *
     * @param  float  $value  Number in front of the unit.
     * @param  Unit  $unit  Unit the number is read in.
     * @param  string|null  $suffix  Unit written after the number.
     */
    public function __construct(
        public float $value,
        public Unit $unit,
        private ?string $suffix = null,
    ) {
        //
    }

    /**
     * Create a size in pixels.
     */
    public static function pixels(float $value): self
    {
        return new self($value, Unit::Pixel);
    }

    /**
     * Create a size in percent.
     */
    public static function percent(float $value): self
    {
        return new self($value, Unit::Percent);
    }

    /**
     * Read a size, dropping decimals unless a percentage keeps them.
     */
    public static function parse(string $size, bool $decimals = false): self
    {
        $written = Str::match('~[\d.,]*(\D*)$~D', $size) ?: Unit::Pixel->value;
        $unit = Unit::tryFrom($written);

        if ($unit === null) {
            return new self((int) $size, Unit::Pixel, $written);
        }

        $keepsDecimals = $decimals && $unit->isPercent();
        $value = $keepsDecimals ? (float) $size : (int) $size;

        return new self($value, $unit);
    }

    /**
     * Whether the size is in a unit MJML allows.
     */
    public function isKnown(): bool
    {
        return $this->suffix === null;
    }

    /**
     * Whether the size is in a unit MJML doesn't allow.
     */
    public function isUnknown(): bool
    {
        return ! $this->isKnown();
    }

    /**
     * Copy the size with another number.
     */
    public function with(float $value): self
    {
        return new self($value, $this->unit, $this->suffix);
    }

    /**
     * Convert the size to pixels, as part of a width.
     */
    public function toPixels(float $width): self
    {
        $value = $this->unit->isPercent() ? $width * $this->value / 100 : $this->value;

        return self::pixels($value);
    }

    /**
     * Convert the size to percent, as part of a width.
     */
    public function toPercent(float $width): self
    {
        if ($this->unit->isPercent()) {
            return self::percent($this->value);
        }

        $value = $width === 0.0 ? 0 : $this->value / $width * 100;

        return self::percent($value);
    }

    /**
     * Round pixels to whole ones, and leave percentages alone.
     */
    public function rounded(): self
    {
        if ($this->unit->isPercent()) {
            return $this;
        }

        return $this->with(Number::round($this->value));
    }

    /**
     * Round pixels to whole ones, and percentages to six decimals.
     */
    public function normalized(): self
    {
        if ($this->unit->isPixel()) {
            return $this->rounded();
        }

        return $this->with(Number::fixed($this->value));
    }

    /**
     * Write the size in CSS.
     */
    public function toString(): string
    {
        return Number::write($this->value).($this->suffix ?? $this->unit->value);
    }

    /**
     * Write the size in a CSS class.
     */
    public function token(): string
    {
        $number = Str::replace('.', '-', Number::write($this->value));

        return "{$this->unit->token()}-{$number}";
    }
}
