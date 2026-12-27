<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Font\Tests\Feature;

use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class FontTest extends TestCase
{
    use ComparesWithMjml;

    private const string FONT = '<x-mj-font name="Raleway" href="https://example.com/raleway.css" />';

    #[Test]
    public function it_loads_a_font_the_body_uses(): void
    {
        $html = $this->email(self::FONT, 'Raleway, Arial, sans-serif');

        $this->assertStringContainsString('<link href="https://example.com/raleway.css" rel="stylesheet" type="text/css">', $html);
        $this->assertStringContainsString('@import url(https://example.com/raleway.css);', $html);
    }

    #[Test]
    public function it_hides_the_font_from_classic_outlook(): void
    {
        $html = $this->email(self::FONT, 'Raleway, Arial, sans-serif');

        $this->assertMatchesRegularExpression(
            '~<!--\[if !mso]><!-->\s*<link href="https://example\.com/raleway\.css"[^>]*>\s*<style type="text/css">\s*@import url\(https://example\.com/raleway\.css\);\s*</style>\s*<!--<!\[endif]-->~',
            $html,
        );
    }

    #[Test]
    #[DataProvider('unused')]
    public function it_leaves_out_a_font_that_can_not_be_used(string $head): void
    {
        $this->assertSame($this->email(''), $this->email($head));
    }

    #[Test]
    #[DataProvider('names')]
    public function it_finds_its_name_in_the_body(string $name, string $family): void
    {
        $html = $this->html(<<<'BLADE'
            <x-mjml>
                <x-mj-head><x-mj-font :name="$name" href="https://example.com/font.css" /></x-mj-head>
                <x-mj-body><x-mj-section><x-mj-column><x-mj-text :font-family="$family">Hello John Doe</x-mj-text></x-mj-column></x-mj-section></x-mj-body>
            </x-mjml>
            BLADE, ['name' => $name, 'family' => $family]);

        $this->assertSame(2, Str::substrCount($html, 'https://example.com/font.css'));
    }

    #[Test]
    public function it_keeps_its_address_inside_the_markup(): void
    {
        $html = $this->html(<<<'BLADE'
            <x-mjml>
                <x-mj-head><x-mj-font name="Raleway" :href="$href" /></x-mj-head>
                <x-mj-body><x-mj-section><x-mj-column><x-mj-text font-family="Raleway">Hello John Doe</x-mj-text></x-mj-column></x-mj-section></x-mj-body>
            </x-mjml>
            BLADE, ['href' => 'https://example.com/?a=1&b=2"></style><script>']);

        $this->assertStringContainsString('<link href="https://example.com/?a=1&amp;b=2%22%3E%3C/style%3E%3Cscript%3E" ', $html);
        $this->assertStringContainsString('@import url(https://example.com/?a=1&b=2%22%3E%3C/style%3E%3Cscript%3E);', $html);
        $this->assertStringNotContainsString('<script>', $html);
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_loads_the_fonts_blade_rendered(string $head, string $expected): void
    {
        $html = $this->email($head, 'Raleway, Arial, sans-serif');

        $this->assertSame([$expected], $this->addresses($html));
    }

    #[Test]
    public function it_keeps_a_built_in_font_from_loading_without_an_address(): void
    {
        $this->assertStringNotContainsString(
            'fonts.googleapis.com',
            $this->email('<x-mj-font name="Ubuntu" href="" />', 'Ubuntu, Arial, sans-serif'),
        );
    }

    #[Test]
    public function it_loads_a_font_of_the_app_when_the_body_uses_it(): void
    {
        Config::set('mjml.fonts', ['Raleway' => 'https://example.com/raleway.css']);

        $this->assertSame(['https://example.com/raleway.css'], $this->addresses($this->email('', 'Raleway, Arial, sans-serif')));
        $this->assertSame([], $this->addresses($this->email('')));
    }

    /**
     * @param  array<string, string|null>  $fonts
     */
    #[Test]
    #[DataProvider('lists')]
    public function it_replaces_the_built_in_fonts_with_those_of_the_app(array $fonts): void
    {
        Config::set('mjml.fonts', $fonts);

        $this->assertSame([], $this->addresses($this->email('', 'Ubuntu, Arial, sans-serif')));
    }

    #[Test]
    public function it_adds_to_the_fonts_of_the_app(): void
    {
        Config::set('mjml.fonts', ['Lora' => 'https://example.com/lora.css']);

        $this->assertSame(
            ['https://example.com/lora.css', 'https://example.com/raleway.css'],
            $this->addresses($this->email(self::FONT, 'Raleway, Lora, serif')),
        );
    }

    /**
     * @param  list<string>  $expected
     */
    #[Test]
    #[DataProvider('replacements')]
    public function it_replaces_a_font_of_the_app(string $href, array $expected): void
    {
        Config::set('mjml.fonts', ['Raleway' => 'https://example.com/app.css']);

        $html = $this->email("<x-mj-font name=\"Raleway\" href=\"{$href}\" />", 'Raleway, Arial, sans-serif');

        $this->assertSame($expected, $this->addresses($html));
    }

    #[Test]
    public function it_keeps_the_address_of_a_font_of_the_app_inside_the_markup(): void
    {
        Config::set('mjml.fonts', ['Raleway' => 'https://example.com/?a=1&b=2"></style><script>']);

        $html = $this->email('', 'Raleway, Arial, sans-serif');

        $this->assertStringContainsString('<link href="https://example.com/?a=1&amp;b=2%22%3E%3C/style%3E%3Cscript%3E" ', $html);
        $this->assertStringContainsString('@import url(https://example.com/?a=1&b=2%22%3E%3C/style%3E%3Cscript%3E);', $html);
        $this->assertStringNotContainsString('<script>', $html);
    }

    #[Test]
    #[DataProvider('fixtures')]
    public function it_matches_the_official_output(string $fixture): void
    {
        $this->assertMatchesMjml(__DIR__."/../Fixtures/{$fixture}.mjml");
    }

    #[Test]
    public function it_only_counts_directly_in_the_first_head(): void
    {
        $font = self::FONT;
        $text = '<x-mj-section><x-mj-column><x-mj-text font-family="Raleway">Hello John Doe</x-mj-text></x-mj-column></x-mj-section>';

        $this->assertStringNotContainsString(
            'raleway.css',
            $this->html("<x-mjml>{$font}<x-mj-head /><x-mj-head>{$font}</x-mj-head><x-mj-body>{$font}{$text}</x-mj-body></x-mjml>"),
        );
    }

    #[Test]
    public function it_leaves_out_attributes_mjml_does_not_have(): void
    {
        $this->assertSame(
            $this->email(self::FONT, 'Raleway'),
            $this->email('<x-mj-font name="Raleway" href="https://example.com/raleway.css" class="custom" media="print" />', 'Raleway'),
        );
    }

    #[Test]
    public function it_is_allowed_in_the_head(): void
    {
        Config::set('mjml.validation', 'strict');

        $this->assertStringContainsString('raleway.css', $this->email(self::FONT, 'Raleway'));
    }

    /**
     * Heads that load no font.
     *
     * @return array<string, array{string}>
     */
    public static function unused(): array
    {
        return [
            'used nowhere' => [self::FONT],
            'no attributes' => ['<x-mj-font />'],
            'no name' => ['<x-mj-font href="https://example.com/arial.css" />'],
            'empty name' => ['<x-mj-font name="" href="https://example.com/arial.css" />'],
            'no address' => ['<x-mj-font name="Arial" />'],
            'empty address' => ['<x-mj-font name="Arial" href="" />'],
        ];
    }

    /**
     * Names of a font and the families they are in.
     *
     * @return array<string, array{string, string}>
     */
    public static function names(): array
    {
        return [
            'first' => ['Raleway', 'Raleway, Arial, sans-serif'],
            'later' => ['Raleway', 'Arial, Raleway, sans-serif'],
            'in single quotes' => ['Playfair Display', "'Playfair Display', sans-serif"],
            'in double quotes' => ['Playfair Display', '"Playfair Display", sans-serif'],
            'in another case' => ['Raleway', 'RALEWAY, sans-serif'],
            'with an apostrophe' => ["Rock'n Roll", '"Rock\'n Roll", sans-serif'],
            'with an ampersand' => ['Black & White', '"Black & White", sans-serif'],
            'with characters of a pattern' => ['M+ (Rounded)', '"M+ (Rounded)", sans-serif'],
            'with only digits' => ['1942', '"1942", sans-serif'],
        ];
    }

    /**
     * Heads written with Blade and the address they load.
     *
     * @return array<string, array{string, string}>
     */
    public static function templates(): array
    {
        $other = '<x-mj-font name="Raleway" href="https://example.com/other.css" />';

        return [
            'behind a condition' => ['@if(false)'.self::FONT.'@else '.$other.'@endif', 'https://example.com/other.css'],
            'after the one of a layout' => [self::FONT.$other, 'https://example.com/other.css'],
            'in a loop' => [
                '@foreach(["Raleway", "Lora"] as $name)<x-mj-font :name="$name" href="https://example.com/{{ strtolower($name) }}.css" />@endforeach',
                'https://example.com/raleway.css',
            ],
        ];
    }

    /**
     * Fonts of an app without Ubuntu.
     *
     * @return array<string, array{array<string, string|null>}>
     */
    public static function lists(): array
    {
        return [
            'none' => [[]],
            'others' => [['Raleway' => 'https://example.com/raleway.css']],
            'without an address' => [['Ubuntu' => null]],
            'with an empty address' => [['Ubuntu' => '']],
        ];
    }

    /**
     * Addresses an email gives a font of the app and the ones it loads.
     *
     * @return array<string, array{string, list<string>}>
     */
    public static function replacements(): array
    {
        return [
            'another address' => ['https://example.com/raleway.css', ['https://example.com/raleway.css']],
            'empty address' => ['', []],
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
            'used by a text' => ['used'],
            'used nowhere' => ['unused'],
            'used only in the head' => ['styles'],
            'more than one' => ['several'],
            'the same name twice and a built-in one' => ['replaced'],
            'address with a query' => ['address'],
            'names with a built-in one or an apostrophe in them' => ['names'],
        ];
    }

    /**
     * Render an email with the given head and font family.
     */
    private function email(string $head, string $family = 'Arial, sans-serif'): string
    {
        return $this->html(<<<BLADE
            <x-mjml>
                <x-mj-head>{$head}</x-mj-head>
                <x-mj-body><x-mj-section><x-mj-column><x-mj-text font-family="{$family}">Hello John Doe</x-mj-text></x-mj-column></x-mj-section></x-mj-body>
            </x-mjml>
            BLADE);
    }

    /**
     * Addresses of the fonts an email links to.
     *
     * @return array<int, string>
     */
    private function addresses(string $html): array
    {
        /** @var Collection<int, string> $addresses */
        $addresses = Str::matchAll('~<link href="([^"]*)"~', $html);

        return $addresses->all();
    }
}
