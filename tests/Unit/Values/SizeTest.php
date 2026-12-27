<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Values;

use Bjnstnkvc\Mjml\Enums\Unit;
use Bjnstnkvc\Mjml\Values\Size;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class SizeTest extends TestCase
{
    #[Test]
    #[DataProvider('sizes')]
    public function it_reads_a_size(string $size, float $value, Unit $unit, string $written): void
    {
        $parsed = Size::parse($size);

        $this->assertSame($value, $parsed->value);
        $this->assertSame($unit, $parsed->unit);
        $this->assertSame($written, $parsed->toString());
    }

    #[Test]
    public function it_keeps_the_decimals_of_a_percentage(): void
    {
        $this->assertSame(33.33, Size::parse('33.33%', decimals: true)->value);
        $this->assertSame(50.0, Size::parse('50.9px', decimals: true)->value);
    }

    #[Test]
    #[DataProvider('units')]
    public function it_knows_the_units_of_mjml(string $size, bool $known): void
    {
        $this->assertSame($known, Size::parse($size)->isKnown());
        $this->assertSame(! $known, Size::parse($size)->isUnknown());
    }

    #[Test]
    public function it_copies_a_size_with_another_number(): void
    {
        $this->assertSame('20%', Size::percent(10)->with(20)->toString());
        $this->assertSame('20em', Size::parse('10em')->with(20)->toString());
    }

    #[Test]
    #[DataProvider('conversions')]
    public function it_converts_a_size(Size $size, string $pixels, string $percent): void
    {
        $this->assertSame($pixels, $size->toPixels(400)->toString());
        $this->assertSame($percent, $size->toPercent(400)->toString());
    }

    #[Test]
    public function it_takes_no_part_of_an_empty_width(): void
    {
        $this->assertSame('0%', Size::pixels(100)->toPercent(0)->toString());
    }

    #[Test]
    #[DataProvider('roundings')]
    public function it_rounds_a_size(Size $size, string $rounded, string $normalized): void
    {
        $this->assertSame($rounded, $size->rounded()->toString());
        $this->assertSame($normalized, $size->normalized()->toString());
    }

    #[Test]
    public function it_writes_a_size_in_a_class(): void
    {
        $this->assertSame('px-150', Size::pixels(150)->token());
        $this->assertSame('per-33-5', Size::percent(33.5)->token());
        $this->assertSame('px-1', Size::parse('1em')->token());
    }

    /**
     * Sizes with the value and unit MJML reads.
     *
     * @return array<string, array{string, float, Unit, string}>
     */
    public static function sizes(): array
    {
        return [
            'pixels' => ['600px', 600.0, Unit::Pixel, '600px'],
            'no unit' => ['600', 600.0, Unit::Pixel, '600px'],
            'decimals' => ['50.9px', 50.0, Unit::Pixel, '50px'],
            'a percentage' => ['33.33%', 33.0, Unit::Percent, '33%'],
            'another unit' => ['1.5em', 1.0, Unit::Pixel, '1em'],
            'a negative size' => ['-5px', -5.0, Unit::Pixel, '-5px'],
            'spaces in front' => [' 20px', 20.0, Unit::Pixel, '20px'],
            'no number' => ['auto', 0.0, Unit::Pixel, '0auto'],
            'nothing' => ['', 0.0, Unit::Pixel, '0px'],
        ];
    }

    /**
     * Sizes, and whether MJML allows their unit.
     *
     * @return array<string, array{string, bool}>
     */
    public static function units(): array
    {
        return [
            'pixels' => ['600px', true],
            'percent' => ['50%', true],
            'no unit' => ['600', true],
            'another unit' => ['10em', false],
            'no number' => ['auto', false],
        ];
    }

    /**
     * Sizes converted as part of 400 pixels.
     *
     * @return array<string, array{Size, string, string}>
     */
    public static function conversions(): array
    {
        return [
            'pixels' => [Size::pixels(100), '100px', '25%'],
            'percent' => [Size::percent(12.5), '50px', '12.5%'],
        ];
    }

    /**
     * Sizes rounded for a width and for a padding.
     *
     * @return array<string, array{Size, string, string}>
     */
    public static function roundings(): array
    {
        return [
            'pixels' => [Size::pixels(2.5), '3px', '3px'],
            'percent' => [Size::percent(12.3456789), '12.3456789%', '12.345679%'],
        ];
    }
}
