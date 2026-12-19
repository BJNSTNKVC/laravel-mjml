<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\View;

use Bjnstnkvc\Mjml\Helpers\ComponentFinder;
use Bjnstnkvc\Mjml\MjmlServiceProvider;
use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class ComponentTest extends TestCase
{
    use ComparesWithMjml;

    /**
     * Folder of the example components.
     */
    private const string FIXTURES = __DIR__.'/../../Fixtures/Sizing';

    /**
     * Use the example components in place of the package's own.
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->app?->instance(ComponentFinder::class, new ComponentFinder(
            self::FIXTURES,
            'Bjnstnkvc\\Mjml\\Tests\\Fixtures\\Sizing',
        ));

        $this->app?->register(MjmlServiceProvider::class, true);

        Blade::anonymousComponentPath(self::FIXTURES.'/components');
        View::addLocation(self::FIXTURES.'/components');
    }

    #[Test]
    public function it_sizes_components_as_mjml_does(): void
    {
        $official = $this->widths((string) file_get_contents(self::FIXTURES.'/widths.html'));

        $this->assertCount(12, $official);
        $this->assertSame($official, $this->widths($this->html($this->components((string) file_get_contents(self::FIXTURES.'/widths.mjml')))));
    }

    /**
     * @param  list<int>  $widths
     */
    #[Test]
    #[DataProvider('emails')]
    public function it_sizes_components_wherever_they_are_written(string $email, array $widths): void
    {
        $html = $this->html($email);

        $this->assertSame($widths, $this->widths($html));
        $this->assertStringNotContainsString('mj-placeholder', $html);
    }

    #[Test]
    public function it_keeps_the_markup_around_components_in_order(): void
    {
        $this->assertSame(
            '<main>One<img width="600"><b>Two</b><img width="600">Three</main>',
            str_replace("\n", '', $this->html('<x-mjml>One<x-mj-image /><b>Two</b><x-mj-image />Three</x-mjml>')),
        );
    }

    #[Test]
    public function it_gives_the_view_the_components_inside(): void
    {
        $this->assertStringContainsString(
            '<section data-columns="2">',
            $this->html('<x-mjml><x-mj-section><x-mj-column /> Lorem ipsum <x-mj-column /></x-mj-section></x-mjml>'),
        );
    }

    #[Test]
    public function it_renders_an_empty_component(): void
    {
        $this->assertSame('<main></main>', $this->html('<x-mjml />'));
    }

    #[Test]
    public function it_waits_for_the_email_to_be_complete(): void
    {
        $this->assertMatchesRegularExpression(
            '~^<mj-placeholder id="\w+"></mj-placeholder>$~',
            $this->html('<x-mj-section><x-mj-column /></x-mj-section>'),
        );
    }

    /**
     * Emails and the widths of their images.
     *
     * @return array<string, array{string, list<int>}>
     */
    public static function emails(): array
    {
        $column = '<x-mj-column><x-mj-image /></x-mj-column>';

        return [
            'in a loop' => [
                "<x-mjml><x-mj-section>@foreach([1, 2, 3, 4] as \$item) {$column} @endforeach</x-mj-section></x-mjml>",
                [150, 150, 150, 150],
            ],
            'behind a condition' => [
                "<x-mjml><x-mj-section>{$column} @if(false) {$column} @endif {$column}</x-mj-section></x-mjml>",
                [300, 300],
            ],
            'in other markup' => [
                "<x-mjml><x-mj-section><div>{$column}</div><div>{$column}</div></x-mj-section></x-mjml>",
                [300, 300],
            ],
            'in a partial' => [
                "<x-mjml><x-mj-section>@include('partial') {$column}</x-mj-section></x-mjml>",
                [200, 200, 200],
            ],
            'in a component of the app that repeats its slot' => [
                '<x-mjml><x-mj-section><x-pair><x-mj-image /></x-pair></x-mj-section></x-mjml>',
                [300, 300],
            ],
            'in a layout component' => [
                "<x-layout><x-mj-section>{$column}{$column}</x-mj-section></x-layout>",
                [250, 250],
            ],
            'in a section of an inherited layout' => [
                "@extends('inherited') @section('content') <x-mj-section>{$column}{$column}</x-mj-section> @endsection",
                [250, 250],
            ],
            'in an email inside another one' => [
                "<x-mjml><x-mj-section>{$column}<x-mj-raw><x-layout><x-mj-image /></x-layout></x-mj-raw>{$column}</x-mj-section></x-mjml>",
                [300, 500, 300],
            ],
        ];
    }

    /**
     * Render Blade markup.
     */
    private function html(string $blade): string
    {
        return trim(Blade::render($blade, deleteCachedView: true));
    }

    /**
     * Widths of the images in an email.
     *
     * @return list<int>
     */
    private function widths(string $html): array
    {
        preg_match_all('~<img\b[^>]*\bwidth="(\d+)"~', $html, $matches);

        return array_map(intval(...), $matches[1]);
    }
}
