<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Enums;

use Bjnstnkvc\Mjml\Enums\Position;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class PositionTest extends TestCase
{
    #[Test]
    #[DataProvider('positions')]
    public function it_places_something(Position $position, bool $isHorizontal, bool $isVertical, bool $isCenter, int $percentage): void
    {
        $this->assertSame($isHorizontal, $position->isHorizontal());
        $this->assertSame($isVertical, $position->isVertical());
        $this->assertSame($isCenter, $position->isCenter());
        $this->assertSame($percentage, $position->percentage());
    }

    /**
     * Positions with their checks and distance in percent.
     *
     * @return array<string, array{Position, bool, bool, bool, int}>
     */
    public static function positions(): array
    {
        return [
            'top' => [Position::Top, false, true, false, 0],
            'right' => [Position::Right, true, false, false, 100],
            'bottom' => [Position::Bottom, false, true, false, 100],
            'left' => [Position::Left, true, false, false, 0],
            'center' => [Position::Center, false, false, true, 50],
        ];
    }
}
