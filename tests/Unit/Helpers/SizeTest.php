<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Helpers;

use Bjnstnkvc\Mjml\Helpers\Size;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class SizeTest extends TestCase
{
    #[Test]
    #[DataProvider('sizes')]
    public function it_reads_a_size(string $written, float $value, string $unit): void
    {
        $size = Size::parse($written);

        $this->assertSame($value, $size->value);
        $this->assertSame($unit, $size->unit);
    }

    #[Test]
    public function it_keeps_the_decimals_of_a_percentage(): void
    {
        $this->assertSame(33.33, Size::parse('33.33%', decimals: true)->value);
        $this->assertSame(50.0, Size::parse('50.9px', decimals: true)->value);
    }

    /**
     * Sizes with the value and unit MJML reads.
     *
     * @return array<string, array{string, float, string}>
     */
    public static function sizes(): array
    {
        return [
            'pixels' => ['600px', 600.0, 'px'],
            'no unit' => ['600', 600.0, 'px'],
            'decimals' => ['50.9px', 50.0, 'px'],
            'a percentage' => ['33.33%', 33.0, '%'],
            'another unit' => ['1.5em', 1.0, 'em'],
            'a negative size' => ['-5px', -5.0, 'px'],
            'spaces in front' => [' 20px', 20.0, 'px'],
            'no number' => ['auto', 0.0, 'auto'],
            'nothing' => ['', 0.0, 'px'],
        ];
    }
}
