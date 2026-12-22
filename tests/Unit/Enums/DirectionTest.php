<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Enums;

use Bjnstnkvc\Mjml\Enums\Direction;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class DirectionTest extends TestCase
{
    #[Test]
    #[DataProvider('directions')]
    public function it_tells_directions_apart(Direction $direction, bool $isLeftToRight, bool $isRightToLeft): void
    {
        $this->assertSame($isLeftToRight, $direction->isLeftToRight());
        $this->assertSame($isRightToLeft, $direction->isRightToLeft());
    }

    /**
     * Directions with their checks.
     *
     * @return array<string, array{Direction, bool, bool}>
     */
    public static function directions(): array
    {
        return [
            'left to right' => [Direction::LeftToRight, true, false],
            'right to left' => [Direction::RightToLeft, false, true],
        ];
    }
}
