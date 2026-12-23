<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Preview\Tests\Unit;

use Bjnstnkvc\Mjml\Components\Preview\View\Components\Preview;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\View\ComponentSlot;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class PreviewTest extends TestCase
{
    private const string STYLE = 'display: none; font-size: 1px; color: #ffffff; line-height: 1px; max-height: 0px; max-width: 0px; opacity: 0; overflow: hidden;';

    #[Test]
    public function it_has_no_attributes(): void
    {
        $preview = Preview::resolve(['class' => 'custom', 'color' => '#333333'])->withAttributes([]);

        $this->assertInstanceOf(Preview::class, $preview);
        $this->assertSame([], $preview->written());
    }

    #[Test]
    public function it_renders_nothing_where_it_is_written(): void
    {
        $this->assertSame('', $this->preview('Hello John Doe')->toHtml());
    }

    #[Test]
    #[DataProvider('contents')]
    public function it_hides_its_contents(string $contents): void
    {
        $this->assertSame(
            '<div style="'.self::STYLE."\">{$contents}</div>",
            $this->preview($contents)->hidden()->toHtml(),
        );
    }

    #[Test]
    public function it_hides_nothing_without_contents(): void
    {
        $this->assertSame('', $this->preview('')->hidden()->toHtml());
    }

    /**
     * Contents of a preview.
     *
     * @return array<string, array{string}>
     */
    public static function contents(): array
    {
        return [
            'text' => ['Hello John Doe'],
            'zero' => ['0'],
            'entities' => ['John &amp; Jane &quot;Doe&quot;&#847;&zwnj;&nbsp;'],
            'tags' => ['Hello <b>John Doe</b>'],
            'comment' => ['<!-- Lorem ipsum -->'],
        ];
    }

    /**
     * Preview with the given contents.
     */
    private function preview(string $contents): Preview
    {
        $preview = Preview::resolve([]);
        $preview->resolveView()(['slot' => new ComponentSlot($contents)]);

        return $preview;
    }
}
