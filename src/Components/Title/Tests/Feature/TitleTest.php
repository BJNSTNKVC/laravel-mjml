<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Title\Tests\Feature;

use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class TitleTest extends TestCase
{
    use ComparesWithMjml;

    #[Test]
    public function it_names_the_document_and_the_email(): void
    {
        $html = $this->email('<x-mj-title>Hello John Doe</x-mj-title>');

        $this->assertStringContainsString('<title>Hello John Doe</title>', $html);
        $this->assertStringContainsString('<div aria-label="Hello John Doe" ', $html);
        $this->assertSame(2, Str::substrCount($html, 'Hello John Doe'));
    }

    #[Test]
    #[DataProvider('blank')]
    public function it_leaves_the_email_without_a_name_when_blank(string $head): void
    {
        $html = $this->email($head);

        $this->assertStringContainsString('<title></title>', $html);
        $this->assertStringNotContainsString('aria-label', $html);
    }

    #[Test]
    #[DataProvider('titles')]
    public function it_escapes_its_text_once(string $contents, string $expected): void
    {
        $html = $this->email("<x-mj-title>{$contents}</x-mj-title>", ['title' => '"John" & <b>Jane</b></title>']);

        $this->assertStringContainsString("<title>{$expected}</title>", $html);
        $this->assertStringContainsString("aria-label=\"{$expected}\"", $html);
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_takes_the_title_blade_rendered(string $head, string $expected): void
    {
        $this->assertStringContainsString("<title>{$expected}</title>", $this->email($head));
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
        $title = '<x-mj-title>Hello John Doe</x-mj-title>';

        $this->assertStringNotContainsString(
            'Hello John Doe',
            $this->html("<x-mjml>{$title}<x-mj-head /><x-mj-head>{$title}</x-mj-head><x-mj-body>{$title}</x-mj-body></x-mjml>"),
        );
    }

    #[Test]
    public function it_leaves_out_attributes_mjml_does_not_have(): void
    {
        $this->assertSame(
            $this->email('<x-mj-title>Hello John Doe</x-mj-title>'),
            $this->email('<x-mj-title class="custom" lang="es">Hello John Doe</x-mj-title>'),
        );
    }

    #[Test]
    public function it_is_allowed_in_the_head(): void
    {
        Config::set('mjml.validation', 'strict');

        $this->assertStringContainsString('<title>Hello John Doe</title>', $this->email('<x-mj-title>Hello John Doe</x-mj-title>'));
    }

    /**
     * Heads that give the email no title.
     *
     * @return array<string, array{string}>
     */
    public static function blank(): array
    {
        return [
            'no title' => [''],
            'no contents' => ['<x-mj-title />'],
            'only spaces' => ['<x-mj-title>   </x-mj-title>'],
            'empty after another' => ['<x-mj-title>Hello John Doe</x-mj-title><x-mj-title />'],
        ];
    }

    /**
     * Titles as written and as they end up in the email.
     *
     * @return array<string, array{string, string}>
     */
    public static function titles(): array
    {
        return [
            'echoed' => ['{{ $title }}', '&quot;John&quot; &amp; &lt;b&gt;Jane&lt;/b&gt;&lt;/title&gt;'],
            'echoed without escaping' => ['{!! $title !!}', '&quot;John&quot; &amp; &lt;b&gt;Jane&lt;/b&gt;&lt;/title&gt;'],
            'entities' => ['John &amp; Jane &quot;Doe&quot;', 'John &amp; Jane &quot;Doe&quot;'],
            'plain characters' => ['John & Jane "Doe"', 'John &amp; Jane &quot;Doe&quot;'],
            'placeholders of other services' => ['Hello @{{ name }} *|NAME|*', 'Hello {{ name }} *|NAME|*'],
        ];
    }

    /**
     * Heads written with Blade and the title they give.
     *
     * @return array<string, array{string, string}>
     */
    public static function templates(): array
    {
        return [
            'behind a condition' => ['@if(false)<x-mj-title>John</x-mj-title>@else<x-mj-title>Jane</x-mj-title>@endif', 'Jane'],
            'with a condition inside' => ['<x-mj-title>Hello @if(true) John @else Jane @endif</x-mj-title>', 'Hello John'],
            'after the one of a layout' => ['<x-mj-title>John</x-mj-title><x-mj-title>Jane</x-mj-title>', 'Jane'],
            'zero' => ['<x-mj-title>{{ 0 }}</x-mj-title>', '0'],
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
            'entities' => ['entities'],
            'text over several lines' => ['lines'],
            'no contents' => ['empty'],
            'more than one' => ['two'],
            'empty after another' => ['last-empty'],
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
}
