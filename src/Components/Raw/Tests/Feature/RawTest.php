<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Raw\Tests\Feature;

use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class RawTest extends TestCase
{
    use ComparesWithMjml;

    #[Test]
    #[DataProvider('contents')]
    public function it_renders_its_contents_unchanged(string $contents): void
    {
        $html = $this->html("<x-mjml><x-mj-body><x-mj-raw>{$contents}</x-mj-raw></x-mj-body></x-mjml>");

        $this->assertStringContainsString($contents, $html);
    }

    #[Test]
    public function it_adds_no_space_after_its_contents(): void
    {
        $html = $this->html('<x-mjml><x-mj-body><x-mj-raw><b>John</b></x-mj-raw> <x-mj-raw><i>Doe</i></x-mj-raw></x-mj-body></x-mjml>');

        $this->assertStringContainsString('<b>John</b><i>Doe</i>', $html);
    }

    #[Test]
    public function it_keeps_the_contents_blade_rendered(): void
    {
        $html = $this->html(
            '<x-mjml><x-mj-body><x-mj-raw>@foreach($names as $name)<p>{{ $name }}</p>@endforeach</x-mj-raw></x-mj-body></x-mjml>',
            ['names' => ['John Doe', '<b>Jane Doe</b>']],
        );

        $this->assertStringContainsString('<p>John Doe</p><p>&lt;b&gt;Jane Doe&lt;/b&gt;</p>', $html);
    }

    #[Test]
    public function it_keeps_the_placeholders_of_other_services(): void
    {
        $html = $this->html('<x-mjml><x-mj-body><x-mj-raw><a href="@{{ unsubscribe }}">*|NAME|*</a></x-mj-raw></x-mj-body></x-mjml>');

        $this->assertStringContainsString('<a href="{{ unsubscribe }}">*|NAME|*</a>', $html);
    }

    #[Test]
    public function it_leaves_the_width_to_the_columns_around_it(): void
    {
        $column = '<x-mj-column />';

        $html = $this->html("<x-mjml><x-mj-body><x-mj-section>{$column}<x-mj-raw><!-- Lorem ipsum --></x-mj-raw>{$column}</x-mj-section></x-mj-body></x-mjml>");

        $this->assertSame(2, Str::substrCount($html, 'class="mj-column-per-50 mj-outlook-group-fix"'));
    }

    #[Test]
    #[DataProvider('fixtures')]
    public function it_matches_the_official_output(string $fixture): void
    {
        $this->assertMatchesMjml(__DIR__."/../Fixtures/{$fixture}.mjml");
    }

    #[Test]
    public function it_leaves_out_attributes_mjml_does_not_have(): void
    {
        $this->assertSame(
            $this->html('<x-mjml><x-mj-body><x-mj-raw>Lorem ipsum</x-mj-raw></x-mj-body></x-mjml>'),
            $this->html('<x-mjml><x-mj-body><x-mj-raw class="custom" id="raw">Lorem ipsum</x-mj-raw></x-mj-body></x-mjml>'),
        );
    }

    #[Test]
    public function it_goes_before_the_document(): void
    {
        $html = $this->html(<<<'BLADE'
            <x-mjml>
                <x-mj-raw position="file-start"><!-- Lorem ipsum --></x-mj-raw>
                <x-mj-body />
                <x-mj-raw position="file-start"><!-- dolor sit amet --></x-mj-raw>
            </x-mjml>
            BLADE);

        $this->assertStringStartsWith("<!-- Lorem ipsum -->\n<!-- dolor sit amet -->\n<!doctype html>\n<html ", $html);
    }

    #[Test]
    public function it_adds_no_line_before_the_document_without_contents(): void
    {
        $this->assertStringStartsWith(
            '<!doctype html>',
            Blade::render('<x-mjml><x-mj-raw position="file-start"> </x-mj-raw><x-mj-body /></x-mjml>'),
        );
    }

    #[Test]
    public function it_takes_its_position_from_the_head(): void
    {
        $html = $this->html(<<<'BLADE'
            <x-mjml>
                <x-mj-head>
                    <x-mj-attributes><x-mj-raw position="file-start" /></x-mj-attributes>
                </x-mj-head>
                <x-mj-raw><!-- Lorem ipsum --></x-mj-raw>
                <x-mj-body />
            </x-mjml>
            BLADE);

        $this->assertStringStartsWith("<!-- Lorem ipsum -->\n<!doctype html>", $html);
    }

    #[Test]
    #[DataProvider('outside')]
    public function it_is_left_out_next_to_the_head_and_body_without_a_position(string $attributes): void
    {
        $this->assertSame(
            $this->html('<x-mjml><x-mj-body /></x-mjml>'),
            $this->html("<x-mjml><x-mj-raw {$attributes}>Lorem ipsum</x-mj-raw><x-mj-body /></x-mjml>"),
        );
    }

    #[Test]
    public function it_is_allowed_wherever_mjml_allows_it(): void
    {
        Config::set('mjml.validation', 'strict');

        $raw = '<x-mj-raw position="file-start"><hr></x-mj-raw>';

        $html = $this->html(<<<BLADE
            <x-mjml>
                {$raw}
                <x-mj-head>{$raw}</x-mj-head>
                <x-mj-body>
                    {$raw}
                    <x-mj-section>{$raw}<x-mj-column>{$raw}</x-mj-column></x-mj-section>
                </x-mj-body>
            </x-mjml>
            BLADE);

        $this->assertSame(5, Str::substrCount($html, '<hr>'));
    }

    /**
     * Contents that have to come out as they are.
     *
     * @return array<string, array{string}>
     */
    public static function contents(): array
    {
        return [
            'text' => ['Lorem ipsum'],
            'tracking pixel' => ['<img src="https://example.com/open.gif?id=1&amp;b=2" alt="" width="1" height="1" />'],
            'entities' => ['&copy; John&nbsp;Doe &lt;john@example.com&gt;'],
            'spaces that do not break' => ["John\u{a0}Doe\u{a0}"],
            'unclosed tag' => ['<div class="intro">'],
            'script' => ["<script>\n    let name = 'John   Doe';\n</script>"],
            'comment for Outlook' => ['<!--[if mso]><p>Hello Outlook</p><![endif]-->'],
            'code of another template language' => ['{% if name < 1 %}Hello{% endif %} <%= name %>'],
        ];
    }

    /**
     * Fixtures compared with the output of MJML.
     *
     * @return array<string, array{string}>
     */
    public static function fixtures(): array
    {
        return [
            'in the body' => ['body'],
            'in the head' => ['head'],
            'in a section and its columns' => ['columns'],
            'before the document' => ['file-start'],
        ];
    }

    /**
     * Attributes of a component that has no place outside.
     *
     * @return array<string, array{string}>
     */
    public static function outside(): array
    {
        return [
            'none' => [''],
            'empty' => ['position=""'],
            'unknown' => ['position="file-end"'],
        ];
    }
}
