<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\HtmlAttributes\Tests\Unit;

use Bjnstnkvc\Mjml\Components\HtmlAttributes\View\Components\HtmlAttribute;
use Bjnstnkvc\Mjml\Components\HtmlAttributes\View\Components\HtmlAttributes;
use Bjnstnkvc\Mjml\Components\HtmlAttributes\View\Components\Selector;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Bjnstnkvc\Mjml\View\Component;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Str;
use Illuminate\View\ComponentSlot;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class HtmlAttributesTest extends TestCase
{
    #[Test]
    public function it_has_a_tag_for_each_part(): void
    {
        $tags = Blade::getClassComponentAliases();

        $this->assertSame(HtmlAttributes::class, $tags['mj-html-attributes']);
        $this->assertSame(Selector::class, $tags['mj-selector']);
        $this->assertSame(HtmlAttribute::class, $tags['mj-html-attribute']);
    }

    /**
     * @param  class-string<Component>  $class
     */
    #[Test]
    #[DataProvider('components')]
    public function it_renders_nothing_where_it_is_written(string $class): void
    {
        $component = $class::resolve([]);
        $component->resolveView()(['slot' => new ComponentSlot('Lorem ipsum')]);

        $this->assertSame('', Str::trim($component->toHtml()));
    }

    #[Test]
    public function it_has_no_path_by_default(): void
    {
        $this->assertNull(Selector::resolve([])->path);
    }

    #[Test]
    public function it_accepts_a_path(): void
    {
        $this->assertSame('.intro > div', Selector::resolve(['path' => '.intro &gt; div'])->path);
    }

    #[Test]
    #[DataProvider('names')]
    public function it_only_accepts_names_a_tag_can_have(?string $name, bool $expected): void
    {
        $this->assertSame($expected, HtmlAttribute::resolve(['name' => $name])->hasValidName());
    }

    #[Test]
    #[DataProvider('contents')]
    public function it_reads_its_value_without_entities(string $contents, string $expected): void
    {
        $attribute = HtmlAttribute::resolve(['name' => 'data-id']);
        $attribute->resolveView()(['slot' => new ComponentSlot($contents)]);

        $this->assertSame($expected, $attribute->text());
    }

    /**
     * Components attributes are written with.
     *
     * @return array<string, array{class-string<Component>}>
     */
    public static function components(): array
    {
        return [
            'HTML attributes' => [HtmlAttributes::class],
            'selector' => [Selector::class],
            'HTML attribute' => [HtmlAttribute::class],
        ];
    }

    /**
     * Names and whether a tag can have them.
     *
     * @return array<string, array{string|null, bool}>
     */
    public static function names(): array
    {
        return [
            'none' => [null, false],
            'empty' => ['', false],
            'hyphens' => ['data-id', true],
            'upper case' => ['data-testId', true],
            'colon' => ['mc:edit', true],
            'number' => ['1', true],
            'space' => ['data id', false],
            'line break at the end' => ["data-id\n", false],
            'quote' => ['data"id', false],
            'equals sign' => ['data=id', false],
            'end of a tag' => ['data>id', false],
        ];
    }

    /**
     * Contents of an attribute and the value they give.
     *
     * @return array<string, array{string, string}>
     */
    public static function contents(): array
    {
        return [
            'nothing' => ['', ''],
            'spaces around it' => ["\n  42\n", '42'],
            'spaces in it' => ['Lorem   ipsum', 'Lorem   ipsum'],
            'HTML' => ['Lorem <b>ipsum</b>', 'Lorem <b>ipsum</b>'],
            'entities' => ['John &amp; Jane &quot;Doe&quot;', 'John & Jane "Doe"'],
        ];
    }
}
