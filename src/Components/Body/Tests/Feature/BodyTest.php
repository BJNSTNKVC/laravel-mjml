<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Body\Tests\Feature;

use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\Concerns\RegistersStandIns;
use Bjnstnkvc\Mjml\Tests\TestCase;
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
