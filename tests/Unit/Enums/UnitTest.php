<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Enums;

use Bjnstnkvc\Mjml\Enums\Unit;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class UnitTest extends TestCase
{
    #[Test]
    #[DataProvider('units')]
    public function it_tells_units_apart(Unit $unit, bool $isPixel, bool $isPercent, string $token): void
    {
        $this->assertSame($isPixel, $unit->isPixel());
        $this->assertSame($isPercent, $unit->isPercent());
        $this->assertSame($token, $unit->token());
    }

    /**
     * Units with their checks and their name in CSS classes.
     *
     * @return array<string, array{Unit, bool, bool, string}>
     */
    public static function units(): array
    {
        return [
            'pixels' => [Unit::Pixel, true, false, 'px'],
            'percent' => [Unit::Percent, false, true, 'per'],
        ];
    }
}
