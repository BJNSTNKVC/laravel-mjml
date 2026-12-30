<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Converter\Translation;

use Bjnstnkvc\Mjml\Converter\Translation\Outline;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Role;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class OutlineTest extends TestCase
{
    #[Test]
    public function it_finds_the_blocks_expressions_make_up(): void
    {
        $outline = new Outline([
            3 => Role::opens('each'),
            4 => Role::standsAlone(),
            5 => Role::opens('if'),
            6 => Role::continues(),
            7 => Role::closes('if'),
            8 => Role::continues(),
            9 => Role::closes('each'),
        ]);

        $this->assertSame([3, 8, 9], $outline->block(3));
        $this->assertSame([5, 6, 7], $outline->block(5));
        $this->assertNull($outline->block(4));
        $this->assertFalse($outline->isLoose(4));
        $this->assertFalse($outline->isLoose(6));
        $this->assertFalse($outline->isUnfinished(3));
        $this->assertTrue($outline->isEnd(7));
        $this->assertFalse($outline->isEnd(6));
    }

    #[Test]
    public function it_finds_what_belongs_to_no_whole_block(): void
    {
        $outline = new Outline([
            Role::continues(),
            Role::closes('if'),
            Role::opens('each'),
            Role::opens('if'),
            Role::continues(),
            Role::closes('each'),
            Role::opens('with'),
        ]);

        $this->assertSame([2, 5], $outline->block(2));
        $this->assertNull($outline->block(3));

        foreach ([0, 1, 3, 4, 6] as $mark) {
            $this->assertTrue($outline->isLoose($mark));
        }

        $this->assertTrue($outline->isUnfinished(3));
        $this->assertTrue($outline->isUnfinished(6));
        $this->assertFalse($outline->isUnfinished(1));
    }
}
