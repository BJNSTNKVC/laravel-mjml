<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Body\Tests\Feature;

use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\Concerns\RegistersStandIns;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class BodyTest extends TestCase
{
    use ComparesWithMjml;
    use RegistersStandIns;

    #[Test]
    public function it_renders_its_components(): void
    {
        $html = $this->html('<x-mjml><x-mj-body><x-mj-raw><p>Hello John Doe</p></x-mj-raw></x-mj-body></x-mjml>');

        $this->assertMatchesRegularExpression(
            '~<body\s[^>]*>\s*<div\s[^>]*>\s*<p>Hello John Doe</p>\s*</div>\s*</body>~',
            $html,
        );
    }

    #[Test]
    #[DataProvider('fixtures')]
    public function it_matches_the_official_output(string $fixture): void
    {
        $this->assertMatchesMjml(__DIR__."/../Fixtures/{$fixture}.mjml");
    }

    #[Test]
    public function it_leaves_out_text_and_tags(): void
    {
        $this->assertSame(
            $this->html('<x-mjml><x-mj-body /></x-mjml>'),
            $this->html('<x-mjml><x-mj-body>Lorem ipsum <p>dolor sit amet</p></x-mj-body></x-mjml>'),
        );
    }

    #[Test]
    public function it_leaves_out_attributes_mjml_does_not_have(): void
    {
        $this->assertSame(
            $this->html('<x-mjml><x-mj-body /></x-mjml>'),
            $this->html('<x-mjml><x-mj-body class="custom" lang="es" dir="rtl" /></x-mjml>'),
        );
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_renders_components_written_with_blade(string $contents, int $count): void
    {
        $html = $this->html("<x-mjml><x-mj-body>{$contents}</x-mj-body></x-mjml>");

        $this->assertSame($count, substr_count($html, '<hr>'));
        $this->assertStringNotContainsString('mj-placeholder', $html);
    }

    #[Test]
    public function it_takes_its_language_and_direction_from_the_email(): void
    {
        $html = $this->html('<x-mjml lang="ar" dir="rtl"><x-mj-body /></x-mjml>');

        $this->assertMatchesRegularExpression('~<div\s+lang="ar"\s+dir="rtl"~', $html);
    }

    #[Test]
    #[DataProvider('parents')]
    public function it_renders_inside_another_component(string $before, string $after): void
    {
        Log::shouldReceive('warning')->once();

        $head = '<x-mj-head><x-mj-title>Lorem ipsum</x-mj-title><x-mj-preview>Dolor sit amet</x-mj-preview></x-mj-head>';
        $body = '<x-mj-body id="inner"><x-mj-raw><p>Hello John Doe</p></x-mj-raw></x-mj-body>';

        $html = $this->html("<x-mjml lang=\"ar\" dir=\"rtl\">{$head}<x-mj-body>{$before}{$body}{$after}</x-mj-body></x-mjml>");

        $this->assertMatchesRegularExpression(
            '~<body\s+id="inner"[^>]*>\s*<div[^>]*>Dolor sit amet</div>\s*<div\s+aria-label="Lorem ipsum"\s+lang="ar"\s+dir="rtl"[^>]*>\s*<p>Hello John Doe</p>~',
            $html,
        );
        $this->assertSame(2, substr_count($html, '</body>'));
    }

    #[Test]
    #[DataProvider('heads')]
    public function it_renders_an_email_with_a_body_in_its_head(string $head): void
    {
        Log::shouldReceive('warning')->once();

        $html = $this->html("<x-mjml><x-mj-head>{$head}</x-mj-head><x-mj-body><x-mj-raw><p>Hello John Doe</p></x-mj-raw></x-mj-body></x-mjml>");

        $this->assertStringContainsString('<p>Hello John Doe</p>', $html);
        $this->assertStringEndsWith('</html>', $html);
    }

    #[Test]
    public function it_escapes_its_attributes(): void
    {
        $html = $this->html(
            '<x-mjml><x-mj-body :background-color="$value" :css-class="$value" :id="$value" /></x-mjml>',
            ['value' => '"><script>'],
        );

        $this->assertSame(4, substr_count($html, '&quot;&gt;&lt;script&gt;'));
        $this->assertStringNotContainsString('<script>', $html);
    }

    #[Test]
    #[DataProvider('widths')]
    public function it_sets_the_width_of_the_components_inside(string $head, string $attributes, int $expected): void
    {
        $html = $this->html("<x-mjml>{$head}<x-mj-body {$attributes}><x-mj-image /></x-mj-body></x-mjml>");

        $this->assertStringContainsString("<img width=\"{$expected}\">", $html);
    }

    /**
     * Fixtures compared with the output of MJML.
     *
     * @return array<string, array{string}>
     */
    public static function fixtures(): array
    {
        return [
            'no attributes' => ['defaults'],
            'every attribute' => ['attributes'],
            'attributes set in the head' => ['inherited'],
            'empty attributes' => ['empty'],
            'components, comments and text' => ['contents'],
            'more than one' => ['two'],
        ];
    }

    /**
     * Contents of a body and the number of components rendered.
     *
     * @return array<string, array{string, int}>
     */
    public static function templates(): array
    {
        $raw = '<x-mj-raw><hr></x-mj-raw>';

        return [
            'in a loop' => ["@foreach([1, 2, 3] as \$item) {$raw} @endforeach", 3],
            'behind a condition' => ["@if(false) {$raw} @else {$raw} @endif", 1],
            'in a tag' => ["<div>{$raw}</div>", 1],
            'in a Blade comment' => ["{{-- {$raw} --}}", 0],
        ];
    }

    /**
     * Markup around a body in the wrong place.
     *
     * @return array<string, array{string, string}>
     */
    public static function parents(): array
    {
        return [
            'body' => ['', ''],
            'section' => ['<x-mj-section>', '</x-mj-section>'],
            'column' => ['<x-mj-section><x-mj-column>', '</x-mj-column></x-mj-section>'],
            'text' => ['<x-mj-section><x-mj-column><x-mj-text>', '</x-mj-text></x-mj-column></x-mj-section>'],
        ];
    }

    /**
     * Contents of a head with a body in the wrong place.
     *
     * @return array<string, array{string}>
     */
    public static function heads(): array
    {
        return [
            'head' => ['<x-mj-body />'],
            'title' => ['<x-mj-title><x-mj-body /></x-mj-title>'],
            'preview' => ['<x-mj-preview><x-mj-body /></x-mj-preview>'],
            'component in the preview' => ['<x-mj-preview><x-mj-section><x-mj-body /></x-mj-section></x-mj-preview>'],
            'style' => ['<x-mj-style><x-mj-body /></x-mj-style>'],
        ];
    }

    /**
     * Heads and attributes, with the width they leave.
     *
     * @return array<string, array{string, string, int}>
     */
    public static function widths(): array
    {
        $head = '<x-mj-head><x-mj-attributes><x-mj-body width="500px" /></x-mj-attributes></x-mj-head>';

        return [
            'none' => ['', '', 600],
            'its own' => ['', 'width="700px"', 700],
            'default of the email' => [$head, '', 500],
            'its own over the default of the email' => [$head, 'width="700px"', 700],
        ];
    }
}
