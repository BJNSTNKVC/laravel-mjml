<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Spacer\Tests\Feature;

use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class SpacerTest extends TestCase
{
    use ComparesWithMjml;

    #[Test]
    public function it_renders_a_space(): void
    {
        $html = $this->email('<x-mj-spacer />');

        $this->assertMatchesRegularExpression('~<div\s+style="height:20px;line-height:20px;"\s*>&#8202;</div>~', $html);
    }

    #[Test]
    public function it_puts_itself_in_a_cell_of_the_column(): void
    {
        $html = $this->email('<x-mj-spacer container-background-color="#fff" css-class="gap" padding="5px" />');

        $this->assertMatchesRegularExpression(
            '~<td\s+class="gap"\s+style="background:#ffffff;font-size:0px;padding:5px;word-break:break-word;">~',
            $html,
        );
    }

    #[Test]
    public function it_takes_its_height(): void
    {
        $html = $this->email('<x-mj-spacer :height="$height" />', ['height' => '50px']);

        $this->assertStringContainsString('style="height:50px;line-height:50px;"', $html);
    }

    #[Test]
    #[DataProvider('fixtures')]
    public function it_matches_the_official_output(string $fixture): void
    {
        $this->assertMatchesMjml(__DIR__."/../Fixtures/{$fixture}.mjml");
    }

    #[Test]
    public function it_leaves_out_what_is_written_inside(): void
    {
        $this->assertSame(
            $this->email('<x-mj-spacer />'),
            $this->email('<x-mj-spacer>Lorem ipsum <x-mj-text>Hello John Doe</x-mj-text></x-mj-spacer>'),
        );
    }

    #[Test]
    public function it_leaves_out_attributes_mjml_does_not_use(): void
    {
        $this->assertSame(
            $this->email('<x-mj-spacer />'),
            $this->email('<x-mj-spacer class="custom" id="space" border="1px solid #000000" width="50px" />'),
        );
    }

    #[Test]
    public function it_escapes_its_attributes(): void
    {
        $attributes = [
            'container-background-color', 'css-class', 'height', 'padding', 'padding-bottom', 'padding-left',
            'padding-right', 'padding-top',
        ];

        $bound = Collection::make($attributes)
            ->map(fn (string $attribute): string => ":{$attribute}=\"\$value\"")
            ->implode(' ');

        $html = $this->email("<x-mj-spacer {$bound} />", ['value' => '"><![endif]--><script>']);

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
            'every attribute' => ['attributes'],
            'attributes set in the head' => ['inherited'],
            'empty attribute' => ['empty'],
            'text inside' => ['contents'],
        ];
    }

    /**
     * Render an email with the given contents in a column.
     *
     * @param  array<string, mixed>  $data
     */
    private function email(string $contents, array $data = []): string
    {
        return $this->html("<x-mjml><x-mj-body><x-mj-section><x-mj-column>{$contents}</x-mj-column></x-mj-section></x-mj-body></x-mjml>", $data);
    }
}
