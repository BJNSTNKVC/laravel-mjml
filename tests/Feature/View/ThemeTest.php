<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\View;

use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Illuminate\View\ComponentAttributeBag;
use Orchestra\Testbench\Attributes\WithConfig;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

#[WithConfig('mjml.validation', 'strict')]
class ThemeTest extends TestCase
{
    #[Test]
    #[DataProvider('places')]
    public function it_fills_in_its_values(string $head, string $text, string $expected): void
    {
        $attributes = new ComponentAttributeBag(['color' => 'var(--theme-accent)']);

        $this->assertStringContainsString($expected, $this->email($text, data: ['attributes' => $attributes], head: $head));
    }

    #[Test]
    public function it_uses_the_theme_of_the_app(): void
    {
        Config::set('mjml.themes.winter', ['primary' => '#0c4a6e']);
        Config::set('mjml.theme', 'winter');

        $this->assertStringContainsString('color:#0c4a6e;', $this->email('<x-mj-text color="var(--theme-primary)">Lorem</x-mj-text>'));
    }

    #[Test]
    #[DataProvider('names')]
    public function it_uses_the_theme_of_the_email(string $attribute, string $color): void
    {
        Config::set('mjml.themes.winter', ['primary' => '#0c4a6e']);

        $html = $this->email('<x-mj-text color="var(--theme-primary)">Lorem</x-mj-text>', $attribute, [
            'name' => 'winter',
            'attributes' => new ComponentAttributeBag(['theme' => 'winter']),
        ]);

        $this->assertStringContainsString("color:{$color};", $html);
        $this->assertStringNotContainsString('winter', $html);
    }

    #[Test]
    public function it_applies_to_contents_rendered_before_a_layout(): void
    {
        View::addLocation(__DIR__.'/../../Fixtures/Blade/views');
        Blade::anonymousComponentPath(__DIR__.'/../../Fixtures/Blade/views/components');
        Config::set('mjml.themes.winter', ['primary' => '#0c4a6e']);

        $html = $this->html(<<<'BLADE'
            <x-email theme="winter">
                <x-mj-section><x-mj-column><x-mj-text color="var(--theme-primary)">Lorem</x-mj-text></x-mj-column></x-mj-section>
            </x-email>
            BLADE);

        $this->assertStringContainsString('color:#0c4a6e;', $html);
    }

    #[Test]
    public function it_keeps_the_theme_of_one_email_out_of_the_next(): void
    {
        Config::set('mjml.themes.winter', ['primary' => '#0c4a6e']);

        $text = '<x-mj-text color="var(--theme-primary)">Lorem</x-mj-text>';
        $html = $this->email($text, 'theme="winter"').$this->email($text);

        $this->assertSame(['#0c4a6e', '#1e3a5f'], Str::matchAll('~;color:(#\w+);~', $html)->all());
    }

    #[Test]
    public function it_completes_a_theme_with_the_default_one(): void
    {
        Config::set('mjml.themes.default.attributes', [
            'mj-text' => ['color' => 'var(--theme-primary)', 'font-family' => 'var(--theme-font)', 'font-size' => '16px'],
        ]);
        Config::set('mjml.themes.winter', [
            'primary' => '#0c4a6e',
            'font' => null,
            'attributes' => ['mj-text' => ['font-size' => '18px']],
        ]);

        $html = $this->email('<x-mj-text>Lorem</x-mj-text>', 'theme="winter"');

        $this->assertStringContainsString('font-family:Helvetica, Arial, sans-serif;font-size:18px;', $html);
        $this->assertStringContainsString('color:#0c4a6e;', $html);
    }

    #[Test]
    public function it_sizes_components_by_its_values(): void
    {
        Config::set('mjml.themes.default.logo', 150);

        $html = $this->email('<x-mj-image src="logo.png" width="var(--theme-logo)px" />');

        $this->assertStringContainsString('width="150"', $html);
    }

    #[Test]
    public function it_loads_its_fonts(): void
    {
        Config::set('mjml.themes.default.font', '"Open Sans", Arial');

        $html = $this->email('<x-mj-text font-family="var(--theme-font)">Lorem</x-mj-text>');

        $this->assertStringContainsString('fonts.googleapis.com/css?family=Open+Sans', $html);
    }

    #[Test]
    public function it_cannot_break_out_of_the_markup(): void
    {
        Config::set('mjml.themes.default.font', '"Lora"></style><script>');

        $html = $this->email(
            '<x-mj-text font-family="var(--theme-font)"><b style="font-family: var(--theme-font)">Lorem</b></x-mj-text>',
            head: '<x-mj-style>a { font-family: var(--theme-font); }</x-mj-style>',
        );

        $this->assertStringContainsString("<b style=\"font-family:'Lora'/stylescript\">", $html);
        $this->assertStringNotContainsString('<script>', $html);
    }

    #[Test]
    public function it_leaves_other_variables_alone(): void
    {
        $css = 'a { color: var(--primary); }';

        $this->assertStringContainsString($css, $this->email('', head: "<x-mj-style>{$css}</x-mj-style>"));
    }

    #[Test]
    #[DataProvider('defaults')]
    public function it_sets_default_attributes(string $head, string $attributes, string $color): void
    {
        Config::set('mjml.themes.default.attributes', [
            'mj-all' => ['color' => '#111111'],
            'mj-button' => ['color' => '#222222'],
            'mj-class' => [
                'quiet' => ['color' => '#333333'],
                'dark' => ['background-color' => '#000000', 'mj-text' => ['color' => '#444444']],
            ],
        ]);

        $html = $this->html(<<<BLADE
            <x-mjml>
                <x-mj-head><x-mj-attributes>{$head}</x-mj-attributes></x-mj-head>
                <x-mj-body>{$attributes}</x-mj-body>
            </x-mjml>
            BLADE);

        $this->assertMatchesRegularExpression("~[;\"]color:{$color};~", $html);
    }

    /**
     * Places for a value, and what ends up in the email.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function places(): array
    {
        return [
            'attribute' => ['', '<x-mj-text color="var(--theme-primary)">Lorem</x-mj-text>', 'color:#1e3a5f;'],
            'part of an attribute' => ['', '<x-mj-text font-family="Lora, var(--theme-font)">Lorem</x-mj-text>', 'font-family:Lora, Helvetica, Arial, sans-serif;'],
            'passed attribute' => ['', '<x-mj-text {{ $attributes }}>Lorem</x-mj-text>', 'color:#c2410c;'],
            'inline style' => ['', '<x-mj-text><a style="color: var(--theme-accent);">Lorem</a></x-mj-text>', '<a style="color:#c2410c;">'],
            'default attribute' => ['<x-mj-attributes><x-mj-text color="var(--theme-accent)" /></x-mj-attributes>', '<x-mj-text>Lorem</x-mj-text>', 'color:#c2410c;'],
            'style' => ['<x-mj-style>a { color: var( --theme-accent ); }</x-mj-style>', '', 'a { color: #c2410c; }'],
            'inlined style' => ['<x-mj-style inline="inline">a { color: var(--theme-accent); }</x-mj-style>', '<x-mj-text><a>Lorem</a></x-mj-text>', '<a style="color:#c2410c;">'],
            'value to fall back on' => ['', '<x-mj-text color="var(--theme-link, rgb(1, 2, 3))">Lorem</x-mj-text>', 'color:rgb(1, 2, 3);'],
            'value with one to fall back on' => ['', '<x-mj-text color="var(--theme-text, #000000)">Lorem</x-mj-text>', 'color:#525252;'],
        ];
    }

    /**
     * Theme attributes of an email, and the color it gets.
     *
     * @return array<string, array{string, string}>
     */
    public static function names(): array
    {
        return [
            'written' => ['theme="winter"', '#0c4a6e'],
            'variable' => [':theme="$name"', '#0c4a6e'],
            'passed on' => ['{{ $attributes }}', '#0c4a6e'],
            'empty' => ['theme=""', '#1e3a5f'],
            'none' => [':theme="null"', '#1e3a5f'],
        ];
    }

    /**
     * Defaults of an email, its body and the color that counts.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function defaults(): array
    {
        $section = fn (string $contents, string $attributes = ''): string => "<x-mj-section {$attributes}><x-mj-column>{$contents}</x-mj-column></x-mj-section>";

        return [
            'every component' => ['', $section('<x-mj-text>Lorem</x-mj-text>'), '#111111'],
            'tag' => ['', $section('<x-mj-button>Lorem</x-mj-button>'), '#222222'],
            'class' => ['', $section('<x-mj-text mj-class="quiet">Lorem</x-mj-text>'), '#333333'],
            'tag inside a class' => ['', $section('<x-mj-text>Lorem</x-mj-text>', 'mj-class="dark"'), '#444444'],
            'every component of the email' => ['<x-mj-all color="#555555" />', $section('<x-mj-button>Lorem</x-mj-button>'), '#555555'],
            'tag of the email' => ['<x-mj-button color="#555555" />', $section('<x-mj-button>Lorem</x-mj-button>'), '#555555'],
            'class of the email' => ['<x-mj-class name="quiet" color="#555555" />', $section('<x-mj-text mj-class="quiet">Lorem</x-mj-text>'), '#555555'],
            'class before a tag of the email' => ['<x-mj-text color="#555555" />', $section('<x-mj-text mj-class="quiet">Lorem</x-mj-text>'), '#333333'],
            'tag inside a class of the email' => ['<x-mj-class name="dark"><x-mj-text color="#555555" /></x-mj-class>', $section('<x-mj-text>Lorem</x-mj-text>', 'mj-class="dark"'), '#555555'],
            'component' => ['', $section('<x-mj-text color="#555555" mj-class="quiet">Lorem</x-mj-text>'), '#555555'],
        ];
    }

    /**
     * Render an email with a single column.
     *
     * @param  array<string, mixed>  $data
     */
    private function email(string $contents, string $attributes = '', array $data = [], string $head = ''): string
    {
        return $this->html(<<<BLADE
            <x-mjml {$attributes}>
                <x-mj-head>{$head}</x-mj-head>
                <x-mj-body><x-mj-section><x-mj-column>{$contents}</x-mj-column></x-mj-section></x-mj-body>
            </x-mjml>
            BLADE, $data);
    }
}
