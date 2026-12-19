<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Mjml\Tests\Feature;

use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class MjmlTest extends TestCase
{
    #[Test]
    public function it_renders_a_whole_document(): void
    {
        $html = $this->html('<x-mjml><body>Hello John Doe</body></x-mjml>');

        $this->assertStringStartsWith('<!doctype html>', $html);
        $this->assertMatchesRegularExpression('~</head>\s*<body>Hello John Doe</body>\s*</html>$~', $html);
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

    /**
     * Render Blade markup.
     *
     * @param  array<string, mixed>  $data
     */
    private function html(string $blade, array $data = []): string
    {
        return trim(Blade::render($blade, $data, deleteCachedView: true));
    }
}
