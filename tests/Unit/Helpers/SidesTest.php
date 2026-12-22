<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Helpers;

use Bjnstnkvc\Mjml\Enums\Unit;
use Bjnstnkvc\Mjml\Helpers\Sides;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class SidesTest extends TestCase
{
    #[Test]
    #[DataProvider('sides')]
    public function it_writes_the_four_sides(Sides $sides, string $written): void
    {
        $this->assertSame($written, $sides->toString());
    }

    /**
     * Sides and how MJML writes them.
     *
     * @return array<string, array{Sides, string}>
     */
    public static function sides(): array
    {
        return [
            'none' => [new Sides(Unit::Pixel), '0px 0px 0px 0px'],
            'pixels' => [new Sides(Unit::Pixel, 1, 2.4, 3.5, 4), '1px 2px 4px 4px'],
            'percent' => [new Sides(Unit::Percent, top: 5 / 3, left: 2.5), '1.666667% 0% 0% 2.5%'],
        ];
    }
}
