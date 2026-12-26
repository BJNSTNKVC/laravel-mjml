<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Helpers;

use Bjnstnkvc\Mjml\Helpers\Number;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class NumberTest extends TestCase
{
    #[Test]
    #[DataProvider('values')]
    public function it_reads_the_number_a_value_starts_with(?string $value, ?int $expected): void
    {
        $this->assertSame($expected, Number::parse($value));
    }

    #[Test]
    #[DataProvider('numbers')]
    public function it_rounds_and_writes_a_number(float $value, float $rounded, float $fixed, string $written): void
    {
        $this->assertSame($rounded, Number::round($value));
        $this->assertSame($fixed, Number::fixed($value));
        $this->assertSame($written, Number::write($value));
    }

    /**
     * Values, with the whole number they start with.
     *
     * @return array<string, array{string|null, int|null}>
     */
    public static function values(): array
    {
        return [
            'whole' => ['20', 20],
            'zero' => ['0', 0],
            'negative' => ['-20px', -20],
            'pixels' => ['20px', 20],
            'decimals' => ['20.9px', 20],
            'spaces' => [' 20 px', 20],
            'text' => ['auto', null],
            'unit only' => ['px', null],
            'empty' => ['', null],
            'nothing' => [null, null],
        ];
    }

    /**
     * Numbers as JavaScript rounds and writes them.
     *
     * @return array<string, array{float, float, float, string}>
     */
    public static function numbers(): array
    {
        return [
            'whole' => [20.0, 20.0, 20.0, '20'],
            'a half' => [2.5, 3.0, 2.5, '2.5'],
            'a negative half' => [-2.5, -2.0, -2.5, '-2.5'],
            'many decimals' => [100 / 3, 33.0, 33.333333, '33.333333333333336'],
        ];
    }
}
