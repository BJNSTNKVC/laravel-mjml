<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Helpers;

use Bjnstnkvc\Mjml\Helpers\BackgroundPosition;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class BackgroundPositionTest extends TestCase
{
    #[Test]
    #[DataProvider('positions')]
    public function it_reads_a_position(string $written, string $position, int $left, int $top): void
    {
        $background = BackgroundPosition::parse($written);

        $this->assertSame($position, $background->toString());
        $this->assertSame($left, $background->left());
        $this->assertSame($top, $background->top());
    }

    /**
     * Positions as MJML reads them, with the distances in percent.
     *
     * @return array<string, array{string, string, int, int}>
     */
    public static function positions(): array
    {
        return [
            'only vertical' => ['bottom', 'center bottom', 50, 100],
            'only horizontal' => ['right', 'right center', 100, 50],
            'only centered' => ['center', 'center center', 50, 50],
            'horizontal first' => ['left bottom', 'left bottom', 0, 100],
            'vertical first' => ['top right', 'right top', 100, 0],
            'centered and horizontal' => ['center left', 'left center', 0, 50],
            'centered and vertical' => ['center bottom', 'center bottom', 50, 100],
            'percent' => ['12.5% 7%', '12.5% 7%', 12, 7],
            'pixels' => ['10px 20px', '10px 20px', 50, 0],
            'both horizontal' => ['left right', 'left right', 0, 0],
            'both vertical' => ['top bottom', 'bottom top', 50, 0],
            'more than two values' => ['left top 5px', 'center top', 50, 0],
        ];
    }
}
