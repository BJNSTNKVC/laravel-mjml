<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Text\Tests\Feature;

use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\Concerns\RegistersStandIns;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class TextTest extends TestCase
{
    use ComparesWithMjml;
    use RegistersStandIns;

    #[Test]
    public function it_renders_its_contents(): void
    {
        $html = $this->email('<x-mj-text><p>Hello <b>John Doe</b></p></x-mj-text>');

        $this->assertMatchesRegularExpression('~<div\s+style="[^"]+"\s*><p>Hello <b>John Doe</b></p></div>~', $html);
    }

    #[Test]
    public function it_puts_itself_in_a_cell_of_the_column(): void
    {
        $html = $this->email('<x-mj-text align="center" container-background-color="#fff" css-class="intro" padding="5px">Lorem ipsum</x-mj-text>');

        $this->assertMatchesRegularExpression(
            '~<td\s+align="center"\s+class="intro"\s+style="background: #ffffff; font-size: 0px; padding: 5px; word-break: break-word;"\s*>~',
            $html,
        );
    }

    #[Test]
    public function it_keeps_the_contents_blade_rendered(): void
    {
        $html = $this->html(
            '<x-mjml><x-mj-body><x-mj-section><x-mj-column><x-mj-text>'
            .'@foreach($names as $name) <p>{{ $name }}</p> @endforeach'
            .'</x-mj-text></x-mj-column></x-mj-section></x-mj-body></x-mjml>',
            ['names' => ['John Doe', '<b>Jane Doe</b>']],
        );

        $this->assertStringContainsString('<p>John Doe</p>  <p>&lt;b&gt;Jane Doe&lt;/b&gt;</p></div>', $html);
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
            $this->email('<x-mj-text>Lorem ipsum</x-mj-text>'),
            $this->email('<x-mj-text class="custom" id="text" background-color="#ffffff" vertical-align="middle">Lorem ipsum</x-mj-text>'),
        );
    }

    #[Test]
    public function it_escapes_its_attributes(): void
    {
        $attributes = [
            'align', 'color', 'container-background-color', 'css-class', 'font-family', 'font-size', 'font-style',
            'font-weight', 'height', 'letter-spacing', 'line-height', 'padding', 'padding-bottom', 'padding-left',
            'padding-right', 'padding-top', 'text-decoration', 'text-transform',
        ];

        $bound = Collection::make($attributes)
            ->map(fn (string $attribute): string => ":{$attribute}=\"\$value\"")
            ->implode(' ');

        $html = $this->html(
            "<x-mjml><x-mj-body><x-mj-section><x-mj-column><x-mj-text {$bound}>Lorem ipsum</x-mj-text></x-mj-column></x-mj-section></x-mj-body></x-mjml>",
            ['value' => '"><![endif]--><script>'],
        );

        $this->assertStringContainsString('&quot;&gt;&lt;![endif]--&gt;&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('"><![endif]--><', $html);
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
            'every attribute but the height' => ['attributes'],
            'height' => ['height'],
            'attributes set in the head' => ['inherited'],
            'empty attributes' => ['empty'],
            'tags, entities and comments' => ['contents'],
        ];
    }

    /**
     * Render an email with the given contents in a column.
     */
    private function email(string $contents): string
    {
        return $this->html("<x-mjml><x-mj-body><x-mj-section><x-mj-column>{$contents}</x-mj-column></x-mj-section></x-mj-body></x-mjml>");
    }
}
