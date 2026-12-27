<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Attributes\Tests\Feature;

use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class AttributesTest extends TestCase
{
    use ComparesWithMjml;

    #[Test]
    public function it_sets_a_default_for_every_component(): void
    {
        $html = $this->email('<x-mj-all css-class="everywhere" />');

        $this->assertStringContainsString('<div class="everywhere"', $html);
        $this->assertStringContainsString('mj-outlook-group-fix everywhere"', $html);
        $this->assertStringContainsString('<td align="left" class="everywhere"', $html);
    }

    #[Test]
    public function it_sets_a_default_for_one_kind_of_component(): void
    {
        $html = $this->email('<x-mj-text css-class="quiet" />');

        $this->assertSame(1, Str::substrCount($html, 'quiet'));
        $this->assertStringContainsString('<td align="left" class="quiet"', $html);
    }

    #[Test]
    public function it_sets_a_default_for_components_with_a_class(): void
    {
        $class = '<x-mj-class name="quiet" color="#999999" />';

        $this->assertStringNotContainsString('#999999', $this->email($class));
        $this->assertStringContainsString('color:#999999;', $this->email($class, 'mj-class="quiet"'));
    }

    #[Test]
    public function it_gives_way_to_the_attributes_of_the_component(): void
    {
        $html = $this->email('<x-mj-all color="#111111" /><x-mj-text color="#222222" /><x-mj-class name="quiet" color="#333333" />', 'mj-class="quiet" color="#444444"');

        $this->assertStringContainsString('color:#444444;', $html);
        $this->assertDoesNotMatchRegularExpression('~#(111111|222222|333333)~', $html);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    #[Test]
    #[DataProvider('templates')]
    public function it_uses_the_defaults_blade_rendered(string $attributes, array $data = []): void
    {
        $this->assertStringContainsString('color:#336699;', $this->email($attributes, 'mj-class="brand"', $data));
    }

    #[Test]
    public function it_escapes_the_values_it_sets(): void
    {
        $html = $this->email('<x-mj-text :css-class="$class" />', data: ['class' => '"><script>']);

        $this->assertStringContainsString('class="&quot;&gt;&lt;script&gt;"', $html);
        $this->assertStringNotContainsString('<script>', $html);
    }

    #[Test]
    public function it_prints_nothing_in_the_email(): void
    {
        $this->assertSame($this->email(''), $this->email('Lorem ipsum <x-mj-all /><x-mj-text>Dolor</x-mj-text><x-mj-class name="quiet">Sit amet</x-mj-class>'));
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
        $attributes = '<x-mj-attributes><x-mj-all color="#336699" /></x-mj-attributes>';
        $section = '<x-mj-section><x-mj-column><x-mj-text>Hello John Doe</x-mj-text></x-mj-column></x-mj-section>';

        $this->assertStringNotContainsString(
            '#336699',
            $this->html("<x-mjml>{$attributes}<x-mj-head><x-mj-all color=\"#336699\" /></x-mj-head><x-mj-head>{$attributes}</x-mj-head><x-mj-body>{$attributes}{$section}</x-mj-body></x-mjml>"),
        );
    }

    #[Test]
    public function it_is_allowed_in_the_head_with_any_attribute(): void
    {
        Config::set('mjml.validation', 'strict');

        $html = $this->email(
            '<x-mj-all href="https://example.com" color="#336699" /><x-mj-text line-height="2" /><x-mj-class name="quiet" href="https://example.com"><x-mj-text line-height="3" /></x-mj-class>',
        );

        $this->assertStringContainsString('color:#336699;', $html);
    }

    /**
     * Defaults written with Blade, all for the same color.
     *
     * @return array<string, array{string, 1?: array<string, mixed>}>
     */
    public static function templates(): array
    {
        return [
            'value of a variable' => ['<x-mj-text :color="$color" />', ['color' => '#336699']],
            'behind a condition' => ['@if(false)<x-mj-all color="#ff0000" />@else<x-mj-all color="#336699" />@endif'],
            'no value' => ['<x-mj-all color="#336699" /><x-mj-text :color="null" />'],
            'in a loop' => [
                '@foreach($colors as $name => $color)<x-mj-class :name="$name" :color="$color" />@endforeach',
                ['colors' => ['quiet' => '#999999', 'brand' => '#336699']],
            ],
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
            'for every component' => ['all'],
            'for each kind of component' => ['tags'],
            'for components with a class' => ['classes'],
            'names of classes' => ['names'],
            'for components inside a class' => ['nested'],
            'the same attribute in every place' => ['precedence'],
            'more than one' => ['repeated'],
            'text and components for the head in it' => ['contents'],
            'attributes no component has' => ['unknown'],
        ];
    }

    /**
     * Render an email with the given defaults and attributes of a text.
     *
     * @param  array<string, mixed>  $data
     */
    private function email(string $defaults, string $attributes = '', array $data = []): string
    {
        return $this->html(<<<BLADE
            <x-mjml>
                <x-mj-head><x-mj-attributes>{$defaults}</x-mj-attributes></x-mj-head>
                <x-mj-body><x-mj-section><x-mj-column><x-mj-text {$attributes}>Hello John Doe</x-mj-text></x-mj-column></x-mj-section></x-mj-body>
            </x-mjml>
            BLADE, $data);
    }
}
