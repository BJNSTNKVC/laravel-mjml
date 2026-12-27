<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Mjml\Tests\Feature;

use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class MjmlTest extends TestCase
{
    use ComparesWithMjml;

    #[Test]
    public function it_renders_a_whole_document(): void
    {
        $html = $this->html('<x-mjml><x-mj-body /></x-mjml>');

        $this->assertStringStartsWith('<!doctype html>', $html);
        $this->assertMatchesRegularExpression('~</head>\s*<body\s[^>]*>.*</body>\s*</html>$~s', $html);
    }

    #[Test]
    #[DataProvider('fixtures')]
    public function it_matches_the_official_output(string $fixture): void
    {
        $this->assertMatchesMjml(__DIR__."/../Fixtures/{$fixture}.mjml");
    }

    #[Test]
    public function it_writes_the_markup_for_outlook_without_spaces_between_tags(): void
    {
        $html = $this->html('<x-mjml><x-mj-body><x-mj-section><x-mj-column /><x-mj-column /></x-mj-section></x-mj-body></x-mjml>');

        $markup = Str::matchAll('~<!--\[if mso \| IE]>(.*?)<!\[endif]-->~s', $html);

        $this->assertCount(5, $markup);
        $this->assertDoesNotMatchRegularExpression('~>\s+<|\s{2}~', $markup->implode(''));
    }

    #[Test]
    public function it_joins_conditions_for_outlook_that_follow_each_other(): void
    {
        $html = $this->html('<x-mjml><x-mj-body><x-mj-section><x-mj-column /><x-mj-column /></x-mj-section></x-mj-body></x-mjml>');

        $this->assertDoesNotMatchRegularExpression('~<!\[endif]-->\s*<!--\[if mso \| IE]>~', $html);
        $this->assertStringContainsString('<!--[if mso | IE]></td><td ', $html);
    }

    #[Test]
    public function it_leaves_out_spaces_readers_never_see(): void
    {
        $html = $this->html('<x-mjml><x-mj-body><x-mj-section><x-mj-column><x-mj-text>Hello   <b>John Doe</b></x-mj-text></x-mj-column></x-mj-section></x-mj-body></x-mjml>');

        $this->assertDoesNotMatchRegularExpression('~\s{2}~', $html);
        $this->assertStringContainsString('>Hello <b>John Doe</b></div>', $html);
    }

    #[Test]
    public function it_keeps_the_line_breaks_of_text_that_shows_them(): void
    {
        $html = $this->html(
            '<x-mjml><x-mj-body><x-mj-section><x-mj-column><x-mj-text><div style="white-space: pre-line">{{ $message }}</div></x-mj-text></x-mj-column></x-mj-section></x-mj-body></x-mjml>',
            ['message' => "Hello John Doe,\n\nLorem ipsum"],
        );

        $this->assertStringContainsString("Hello John Doe,\n\nLorem ipsum</div>", $html);
    }

    #[Test]
    #[DataProvider('fixtures')]
    public function it_is_smaller_than_the_official_output(string $fixture): void
    {
        $path = __DIR__."/../Fixtures/{$fixture}";
        $html = $this->html((string) file_get_contents("{$path}.mjml"));

        $this->assertLessThan(filesize("{$path}.html"), strlen($html));
    }

    #[Test]
    public function it_adds_the_styles_of_a_tag_to_the_head_once(): void
    {
        $html = $this->html('<x-mjml><x-mj-body><x-mj-image /><x-mj-section><x-mj-column><x-mj-image /></x-mj-column></x-mj-section></x-mj-body></x-mjml>');

        $this->assertSame(1, Str::substrCount($html, 'table.mj-full-width-mobile'));
        $this->assertStringContainsString('@media only screen and (max-width:479px)', $html);
    }

    #[Test]
    public function it_adds_the_styles_of_each_component_to_the_head(): void
    {
        $carousel = '<x-mj-carousel><x-mj-carousel-image /></x-mj-carousel>';
        $html = $this->html("<x-mjml><x-mj-body><x-mj-section><x-mj-column>{$carousel}{$carousel}</x-mj-column></x-mj-section></x-mj-body></x-mjml>");

        $ids = Str::matchAll('~\.mj-carousel-([0-9a-f]{16})-icons-cell \{~', $html);

        $this->assertCount(2, $ids->unique());
    }

    #[Test]
    public function it_puts_the_styles_of_components_before_those_of_tags(): void
    {
        $contents = '<x-mj-image /><x-mj-carousel><x-mj-carousel-image /></x-mj-carousel>';
        $html = $this->html("<x-mjml><x-mj-body><x-mj-section><x-mj-column>{$contents}</x-mj-column></x-mj-section></x-mj-body></x-mjml>");

        $this->assertMatchesRegularExpression('~<style type="text/css">\s*\.mj-carousel \{.*table\.mj-full-width-mobile~s', $html);
    }

    #[Test]
    public function it_puts_the_styles_of_components_between_the_media_queries_and_the_head(): void
    {
        $html = $this->html(<<<'BLADE'
            <x-mjml>
                <x-mj-head><x-mj-raw><meta name="color-scheme" content="light"></x-mj-raw></x-mj-head>
                <x-mj-body><x-mj-section><x-mj-column><x-mj-image /></x-mj-column></x-mj-section></x-mj-body>
            </x-mjml>
            BLADE);

        $this->assertMatchesRegularExpression('~\(min-width:480px\).*table\.mj-full-width-mobile.*<meta name="color-scheme".*</head>~s', $html);
    }

    #[Test]
    public function it_leaves_out_the_styles_of_components_in_the_head(): void
    {
        $html = $this->html('<x-mjml><x-mj-head><x-mj-attributes><x-mj-image /></x-mj-attributes></x-mj-head><x-mj-body /></x-mjml>');

        $this->assertStringNotContainsString('mj-full-width-mobile', $html);
    }

    #[Test]
    #[DataProvider('misplaced')]
    public function it_renders_an_email_with_components_of_the_head_in_its_body(string $contents): void
    {
        Log::shouldReceive('warning')->once();

        $html = $this->html("<x-mjml><x-mj-body>{$contents}<x-mj-section><x-mj-column><x-mj-image /></x-mj-column></x-mj-section></x-mj-body></x-mjml>");

        $this->assertStringContainsString('.mj-column-per-100 { width:100% !important;', $html);
        $this->assertStringContainsString('table.mj-full-width-mobile', $html);
        $this->assertStringContainsString('width="550">', $html);
    }

    #[Test]
    public function it_leaves_out_everything_outside_the_head_and_body(): void
    {
        $this->assertSame(
            $this->html('<x-mjml><x-mj-body /></x-mjml>'),
            $this->html('<x-mjml>Lorem ipsum<x-mj-body /><p>dolor</p><!-- sit amet --></x-mjml>'),
        );
    }

    #[Test]
    public function it_leaves_out_attributes_mjml_does_not_have(): void
    {
        $this->assertSame($this->html('<x-mjml />'), $this->html('<x-mjml id="email" class="custom" />'));
    }

    #[Test]
    public function it_leaves_out_the_version_for_older_outlook_inboxes(): void
    {
        $this->assertSame($this->html('<x-mjml />'), $this->html('<x-mjml owa="desktop" />'));
    }

    #[Test]
    #[DataProvider('languages')]
    public function it_renders_its_language(string $attribute, string $expected): void
    {
        $this->assertMatchesRegularExpression("~<html\s+lang=\"{$expected}\"~", $this->html("<x-mjml {$attribute} />"));
    }

    #[Test]
    #[DataProvider('directions')]
    public function it_renders_its_direction(string $attribute, string $expected): void
    {
        $this->assertMatchesRegularExpression("~<html\s[^>]*\sdir=\"{$expected}\"~", $this->html("<x-mjml {$attribute} />"));
    }

    #[Test]
    public function it_escapes_its_attributes(): void
    {
        $html = $this->html('<x-mjml :lang="$value" :dir="$value" />', ['value' => '"><script>']);

        $this->assertSame(2, Str::substrCount($html, '="&quot;&gt;&lt;script&gt;"'));
        $this->assertStringNotContainsString('<script>', $html);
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
            'empty attributes' => ['empty'],
            'version for older Outlook inboxes' => ['owa'],
            'language' => ['lang'],
            'direction' => ['dir'],
            'contents outside the head and body' => ['outside'],
            'fonts used in the body' => ['fonts'],
            'markup for classic Outlook' => ['outlook'],
        ];
    }

    /**
     * Components of the head, written in the body.
     *
     * @return array<string, array{string}>
     */
    public static function misplaced(): array
    {
        return [
            'without markup' => ['<x-mj-title>Lorem ipsum</x-mj-title>'],
            'with components of its own' => ['<x-mj-attributes><x-mj-text /></x-mj-attributes>'],
            'head' => ['<x-mj-head><x-mj-title>Lorem ipsum</x-mj-title></x-mj-head>'],
        ];
    }

    /**
     * Languages as written in a template.
     *
     * @return array<string, array{string, string}>
     */
    public static function languages(): array
    {
        return [
            'none' => ['', 'und'],
            'null' => [':lang="null"', 'und'],
            'empty' => ['lang=""', 'und'],
            'text' => ['lang="es"', 'es'],
            'locale of the app' => [':lang="app()->getLocale()"', 'en'],
        ];
    }

    /**
     * Directions as written in a template.
     *
     * @return array<string, array{string, string}>
     */
    public static function directions(): array
    {
        return [
            'none' => ['', 'auto'],
            'null' => [':dir="null"', 'auto'],
            'empty' => ['dir=""', 'auto'],
            'text' => ['dir="rtl"', 'rtl'],
        ];
    }
}
