<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Raw\Tests\Unit;

use Bjnstnkvc\Mjml\Components\Raw\View\Components\Raw;
use Bjnstnkvc\Mjml\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class RawTest extends TestCase
{
    #[Test]
    public function it_has_no_position_by_default(): void
    {
        $this->assertNull(Raw::resolve([])->position);
    }

    #[Test]
    public function it_accepts_a_position(): void
    {
        $this->assertSame('file-start', Raw::resolve(['position' => 'file-start'])->position);
    }

    #[Test]
    public function it_takes_no_part_in_sharing_the_width(): void
    {
        $this->assertTrue(Raw::resolve([])->isRaw());
    }

    #[Test]
    #[DataProvider('positions')]
    public function it_knows_whether_it_goes_before_the_document(?string $position, bool $expected): void
    {
        $this->assertSame($expected, Raw::resolve(['position' => $position])->isFileStart());
    }

    /**
     * Positions and whether they are before the document.
     *
     * @return array<string, array{string|null, bool}>
     */
    public static function positions(): array
    {
        return [
            'none' => [null, false],
            'empty' => ['', false],
            'start of the file' => ['file-start', true],
            'unknown' => ['file-end', false],
        ];
    }
}
