<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Title\Tests\Unit;

use Bjnstnkvc\Mjml\Components\Title\View\Components\Title;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\View\ComponentSlot;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class TitleTest extends TestCase
{
    #[Test]
    public function it_has_no_attributes(): void
    {
        $title = Title::resolve(['class' => 'custom', 'lang' => 'en'])->withAttributes([]);

        $this->assertInstanceOf(Title::class, $title);
        $this->assertSame([], $title->written());
    }

    #[Test]
    public function it_renders_nothing_where_it_is_written(): void
    {
        $this->assertSame('', $this->title('Hello John Doe')->toHtml());
    }

    #[Test]
    #[DataProvider('contents')]
    public function it_reads_its_text(string $contents, string $expected): void
    {
        $this->assertSame($expected, $this->title($contents)->text());
    }

    /**
     * Contents of a title and the text in them.
     *
     * @return array<string, array{string, string}>
     */
    public static function contents(): array
    {
        return [
            'nothing' => ['', ''],
            'only spaces' => ["\n    \n", ''],
            'text' => ['Hello John Doe', 'Hello John Doe'],
            'spaces around the text' => ["\n    Hello John Doe\n", 'Hello John Doe'],
            'zero' => ['0', '0'],
            'entities' => ['John &amp; Jane &quot;Doe&quot; &#039;&copy;&#039;', 'John & Jane "Doe" \'©\''],
            'entities of entities' => ['&amp;lt;b&amp;gt;', '&lt;b&gt;'],
            'tags' => ['Hello <b>John Doe</b>', 'Hello <b>John Doe</b>'],
        ];
    }

    /**
     * Title with the given contents.
     */
    private function title(string $contents): Title
    {
        $title = Title::resolve([]);
        $title->resolveView()(['slot' => new ComponentSlot($contents)]);

        return $title;
    }
}
