<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Mjml\Tests\Feature;

use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\Concerns\RegistersStandIns;
use Bjnstnkvc\Mjml\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class MjmlTest extends TestCase
{
    use ComparesWithMjml;
    use RegistersStandIns;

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

        preg_match_all('~<!--\[if mso \| IE]>(.*?)<!\[endif]-->~s', $html, $matches);

        $this->assertCount(5, $matches[1]);
        $this->assertDoesNotMatchRegularExpression('~>\s+<|\s{2}~', implode('', $matches[1]));
    }

    #[Test]
    public function it_joins_conditions_for_outlook_that_follow_each_other(): void
    {
        $html = $this->html('<x-mjml><x-mj-body><x-mj-section><x-mj-column /><x-mj-column /></x-mj-section></x-mj-body></x-mjml>');

        $this->assertDoesNotMatchRegularExpression('~<!\[endif]-->\s*<!--\[if mso \| IE]>~', $html);
        $this->assertStringContainsString('<!--[if mso | IE]></td><td ', $html);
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

        $this->assertSame(2, substr_count($html, '="&quot;&gt;&lt;script&gt;"'));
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
