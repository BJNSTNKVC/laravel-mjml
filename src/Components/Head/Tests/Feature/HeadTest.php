<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Head\Tests\Feature;

use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\Fixtures\Examples\Email\View\Components\All;
use Bjnstnkvc\Mjml\Tests\Fixtures\Examples\Email\View\Components\Attributes;
use Bjnstnkvc\Mjml\Tests\Fixtures\Examples\Email\View\Components\Raw;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class HeadTest extends TestCase
{
    use ComparesWithMjml;

    /**
     * Stand in for the components the package doesn't have yet.
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Blade::anonymousComponentPath(__DIR__.'/../../../../../tests/Fixtures/components');
        Blade::components([
            'mj-all' => All::class,
            'mj-attributes' => Attributes::class,
            'mj-raw' => Raw::class,
        ]);
        View::addNamespace('mjml', __DIR__.'/../../../../../tests/Fixtures/Examples/Email/resources/views');
    }

    #[Test]
    public function it_renders_its_components_at_the_end_of_the_head(): void
    {
        $html = $this->html('<x-mj-head><x-mj-raw><base target="_blank"></x-mj-raw></x-mj-head><body>Hello John Doe</body>');

        $this->assertMatchesRegularExpression(
            '~<!\[endif]-->\s*<base target="_blank">\s*</head>\s*<body>Hello John Doe</body>~',
            $html,
        );
        $this->assertSame(1, substr_count($html, '<base'));
    }

    #[Test]
    #[DataProvider('fixtures')]
    public function it_matches_the_official_output(string $fixture): void
    {
        $this->assertMatchesMjml(__DIR__."/../Fixtures/{$fixture}.mjml");
    }

    #[Test]
    public function it_leaves_out_its_attributes(): void
    {
        $this->assertSame($this->html('<x-mj-head />'), $this->html('<x-mj-head id="head" class="custom" />'));
    }

    #[Test]
    public function it_leaves_out_text_and_tags(): void
    {
        $this->assertSame(
            $this->html('<x-mj-head />'),
            $this->html('<x-mj-head>Lorem ipsum <style>p { margin: 0; }</style></x-mj-head>'),
        );
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_renders_components_written_with_blade(string $contents, int $count): void
    {
        $html = $this->html("<x-mj-head>{$contents}</x-mj-head>");

        $this->assertSame($count, substr_count($html, '<base>'));
        $this->assertStringNotContainsString('mj-placeholder', $html);
    }

    /**
     * Fixtures compared with the output of MJML.
     *
     * @return array<string, array{string}>
     */
    public static function fixtures(): array
    {
        return [
            'no contents' => ['empty'],
            'components and comments' => ['contents'],
            'text' => ['text'],
            'after the body' => ['after-body'],
            'more than one' => ['two'],
        ];
    }

    /**
     * Contents of a head and the number of components rendered.
     *
     * @return array<string, array{string, int}>
     */
    public static function templates(): array
    {
        $raw = '<x-mj-raw><base></x-mj-raw>';

        return [
            'in a loop' => ["@foreach([1, 2, 3] as \$item) {$raw} @endforeach", 3],
            'behind a condition' => ["@if(false) {$raw} @else {$raw} @endif", 1],
            'in a Blade comment' => ["{{-- {$raw} --}}", 0],
        ];
    }

    /**
     * Render Blade markup in an email.
     */
    private function html(string $blade): string
    {
        return Blade::render("<x-mjml>{$blade}</x-mjml>", deleteCachedView: true);
    }
}
