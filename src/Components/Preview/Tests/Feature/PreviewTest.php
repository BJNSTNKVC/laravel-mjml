<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Preview\Tests\Feature;

use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class PreviewTest extends TestCase
{
    use ComparesWithMjml;

    private const string STYLE = 'display:none;font-size:1px;color:#ffffff;line-height:1px;max-height:0px;max-width:0px;opacity:0;overflow:hidden;';

    #[Test]
    public function it_comes_first_in_the_body(): void
    {
        $html = $this->email('<x-mj-preview>Hello John Doe</x-mj-preview>');

        $this->assertMatchesRegularExpression(
            '~<body[^>]*>\s*'.preg_quote($this->hidden('Hello John Doe'), '~').'\s*<div lang=~',
            $html,
        );
        $this->assertSame(1, Str::substrCount($html, 'Hello John Doe'));
    }

    #[Test]
    #[DataProvider('blank')]
    public function it_leaves_the_email_without_one_when_blank(string $head): void
    {
        $this->assertSame($this->email(''), $this->email($head));
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_shows_what_blade_rendered(string $head, string $expected): void
    {
        $html = $this->email($head, ['text' => 'John & <b>Jane</b>']);

        $this->assertStringContainsString($this->hidden($expected), $html);
        $this->assertSame(1, Str::substrCount($html, 'display:none'));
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
        $preview = '<x-mj-preview>Hello John Doe</x-mj-preview>';

        $this->assertStringNotContainsString(
            'Hello John Doe',
            $this->html("<x-mjml>{$preview}<x-mj-head /><x-mj-head>{$preview}</x-mj-head><x-mj-body>{$preview}</x-mj-body></x-mjml>"),
        );
    }

    #[Test]
    public function it_leaves_out_attributes_mjml_does_not_have(): void
    {
        $this->assertSame(
            $this->email('<x-mj-preview>Hello John Doe</x-mj-preview>'),
            $this->email('<x-mj-preview class="custom" color="#333333">Hello John Doe</x-mj-preview>'),
        );
    }

    #[Test]
    public function it_is_allowed_in_the_head(): void
    {
        Config::set('mjml.validation', 'strict');

        $this->assertStringContainsString('Hello John Doe', $this->email('<x-mj-preview>Hello John Doe</x-mj-preview>'));
    }

    /**
     * Heads that give the email no preview.
     *
     * @return array<string, array{string}>
     */
    public static function blank(): array
    {
        return [
            'no contents' => ['<x-mj-preview />'],
            'only spaces' => ["<x-mj-preview>  \n  </x-mj-preview>"],
            'a condition that is not met' => ['<x-mj-preview>@if(false) John @endif</x-mj-preview>'],
            'empty after another' => ['<x-mj-preview>Hello John Doe</x-mj-preview><x-mj-preview />'],
        ];
    }

    /**
     * Heads written with Blade and the preview they give.
     *
     * @return array<string, array{string, string}>
     */
    public static function templates(): array
    {
        return [
            'echoed' => ['<x-mj-preview>{{ $text }}</x-mj-preview>', 'John &amp; &lt;b&gt;Jane&lt;/b&gt;'],
            'echoed without escaping' => ['<x-mj-preview>{!! $text !!}</x-mj-preview>', 'John & <b>Jane</b>'],
            'placeholders of other services' => ['<x-mj-preview>Hello @{{ name }} *|NAME|*</x-mj-preview>', 'Hello {{ name }} *|NAME|*'],
            'behind a condition' => ['@if(false)<x-mj-preview>John</x-mj-preview>@else<x-mj-preview>Jane</x-mj-preview>@endif', 'Jane'],
            'after the one of a layout' => ['<x-mj-preview>John</x-mj-preview><x-mj-preview>Jane</x-mj-preview>', 'Jane'],
            'zero' => ['<x-mj-preview>{{ 0 }}</x-mj-preview>', '0'],
            'filled up with spaces' => ["<x-mj-preview>John{!! str_repeat('&#847;&zwnj;&nbsp;', 2) !!}</x-mj-preview>", 'John&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;'],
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
            'text' => ['text'],
            'tags, entities and comments' => ['contents'],
            'no contents' => ['empty'],
            'only a comment' => ['comment'],
            'more than one' => ['two'],
            'empty after another' => ['last-empty'],
            'font' => ['font'],
        ];
    }

    /**
     * Render an email with the given head.
     *
     * @param  array<string, mixed>  $data
     */
    private function email(string $head, array $data = []): string
    {
        return $this->html("<x-mjml><x-mj-head>{$head}</x-mj-head><x-mj-body /></x-mjml>", $data);
    }

    /**
     * Preview as it is in the finished email.
     */
    private function hidden(string $contents): string
    {
        return '<div style="'.self::STYLE."\">{$contents}</div>";
    }
}
