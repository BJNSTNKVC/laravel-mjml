<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Style\Tests\Unit;

use Bjnstnkvc\Mjml\Components\Style\View\Components\Style;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\View\ComponentSlot;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class StyleTest extends TestCase
{
    #[Test]
    #[DataProvider('places')]
    public function it_reads_where_its_css_goes(string|bool|null $inline, bool $expected): void
    {
        $this->assertSame($expected, Style::resolve(['inline' => $inline])->isInline());
    }

    #[Test]
    public function it_renders_nothing_where_it_is_written(): void
    {
        $this->assertSame('', $this->style('.intro { color: #333333; }')->toHtml());
    }

    #[Test]
    #[DataProvider('contents')]
    public function it_keeps_its_css_as_it_is(string $contents, string $expected): void
    {
        $this->assertSame($expected, $this->style($contents)->css());
    }

    /**
     * Values of the attribute and whether they put the CSS on elements.
     *
     * @return array<string, array{string|bool|null, bool}>
     */
    public static function places(): array
    {
        return [
            'none' => [null, false],
            'inline' => ['inline', true],
            'without a value' => [true, true],
            'false' => [false, false],
            'empty' => ['', false],
            'anything else' => ['yes', false],
        ];
    }

    /**
     * Contents of a style and the CSS they give.
     *
     * @return array<string, array{string, string}>
     */
    public static function contents(): array
    {
        return [
            'nothing' => ['', ''],
            'only spaces' => ["\n  \n", ''],
            'spaces around it' => ["\n  a { color: red; }\n", 'a { color: red; }'],
            'child selector and quotes' => ['a > b { font-family: "Open Sans"; }', 'a > b { font-family: "Open Sans"; }'],
        ];
    }

    /**
     * Style with the given contents.
     */
    private function style(string $contents): Style
    {
        $style = Style::resolve([]);
        $style->resolveView()(['slot' => new ComponentSlot($contents)]);

        return $style;
    }
}
