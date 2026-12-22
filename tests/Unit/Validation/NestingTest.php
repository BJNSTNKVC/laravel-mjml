<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Validation;

use Bjnstnkvc\Mjml\Validation\Nesting;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class NestingTest extends TestCase
{
    #[Test]
    public function it_knows_the_tags_mjml_has_rules_for(): void
    {
        $this->assertTrue(Nesting::knows('mjml'));
        $this->assertTrue(Nesting::knows('mj-text'));
        $this->assertTrue(Nesting::knows('mj-title'));
        $this->assertFalse(Nesting::knows('mj-all'));
        $this->assertFalse(Nesting::knows('mj-panel'));
    }

    #[Test]
    #[DataProvider('pairs')]
    public function it_tells_where_a_tag_may_go(string $parent, string $child, bool $allowed): void
    {
        $this->assertSame($allowed, Nesting::allows($parent, $child));
    }

    #[Test]
    public function it_lists_the_parents_of_a_tag(): void
    {
        $this->assertSame(['mj-attributes', 'mj-body', 'mj-wrapper'], Nesting::parents('mj-section'));
        $this->assertSame(['mj-attributes'], Nesting::parents('mj-panel'));
    }

    #[Test]
    public function it_tells_which_tags_only_take_components(): void
    {
        $this->assertTrue(Nesting::takesOnlyComponents('mj-section'));
        $this->assertFalse(Nesting::takesOnlyComponents('mj-text'));
        $this->assertFalse(Nesting::takesOnlyComponents('mj-panel'));
    }

    /**
     * Tags with one inside them, and whether MJML allows it.
     *
     * @return array<string, array{string, string, bool}>
     */
    public static function pairs(): array
    {
        return [
            'in its place' => ['mj-section', 'mj-column', true],
            'in another place' => ['mj-section', 'mj-text', false],
            'in a tag for text' => ['mj-text', 'mj-image', false],
            'any tag in the defaults' => ['mj-attributes', 'mj-text', true],
            'a tag without rules' => ['mj-section', 'mj-panel', true],
            'in a tag without rules' => ['mj-class', 'mj-text', true],
        ];
    }
}
