<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\Integration;

use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\Fixtures\Blade\Wrap;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class BladeTest extends TestCase
{
    use ComparesWithMjml;

    /**
     * Folder of the fixtures.
     */
    private const string FIXTURES = __DIR__.'/../../Fixtures/Blade';

    /**
     * Find the partials and components of the fixtures.
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        View::addLocation(self::FIXTURES.'/views');
        Blade::anonymousComponentPath(self::FIXTURES.'/views/components');
    }

    #[Test]
    #[DataProvider('emails')]
    public function it_lays_out_an_email_as_if_it_was_written_by_hand(string $email): void
    {
        $this->assertEmail($email);
    }

    #[Test]
    #[DataProvider('emails')]
    public function it_lays_out_an_email_with_the_tags_of_mjml(string $email): void
    {
        $this->assertEmail(Str::replace('x-mj', 'mj', $email));
    }

    #[Test]
    public function it_renders_mjml_tags_in_a_component_that_returns_a_string(): void
    {
        Blade::component('wrap', Wrap::class);

        $html = $this->html('<mjml><mj-body><x-wrap><mj-raw><p>Lorem</p></mj-raw></x-wrap></mj-body></mjml>');

        $this->assertStringContainsString('<!-- wrap --><p>Lorem</p>', $html);
    }

    #[Test]
    public function it_fails_on_a_misspelled_mjml_tag(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unable to locate a class or view for component [mj-txt].');

        $this->html('<mj-txt>Lorem</mj-txt>');
    }

    /**
     * Emails written with Blade.
     *
     * @return array<string, array{string}>
     */
    public static function emails(): array
    {
        $column = '<x-mj-column background-color="#f4f4f4" padding-left="10px"><x-mj-text>%s</x-mj-text></x-mj-column>';
        $columns = sprintf($column, 'Lorem').sprintf($column, 'Ipsum').sprintf($column, 'Dolor');

        return [
            'with columns in a loop' => [
                self::email('@foreach($products as $product) '.sprintf($column, '{{ $product }}').' @endforeach'),
            ],
            'with a column and a section behind a condition' => [
                self::email($columns.'@if($discount) '.sprintf($column, '10% off').' @endif')
                .'@unless(true) <x-mj-section /> @endunless',
            ],
            'with a partial in a loop' => [
                self::email('@foreach($products as $product) @include(\'product\') @endforeach'),
            ],
            'with a partial for each item' => [
                self::email('@each(\'product\', $products, \'product\')'),
            ],
            'with a section from a partial' => [
                self::email($columns, "@include('footer')"),
            ],
            'with components of the app that pass on attributes' => [
                self::email('@foreach($products as $product) <x-card :title="$product" padding-left="10px" /> @endforeach'),
            ],
            'with dynamic components' => [
                self::email(
                    '@foreach($products as $product) <x-dynamic-component component="mj-column" background-color="#f4f4f4" padding-left="10px">'
                    .'<x-mj-text>{{ $product }}</x-mj-text></x-dynamic-component> @endforeach',
                ),
            ],
            'with a layout component' => [
                '<x-email>'.self::header().'<x-mj-section>'.$columns.'</x-mj-section></x-email>',
            ],
            'with an inherited layout' => [
                "@extends('layout') @section('content') ".self::header().'<x-mj-section>'.$columns.'</x-mj-section> @endsection',
            ],
        ];
    }

    /**
     * Assert that an email matches the one written by hand.
     */
    private function assertEmail(string $email): void
    {
        $this->assertSameMarkup(
            (string) file_get_contents(self::FIXTURES.'/email.html'),
            $this->html($email, [
                'name' => 'John Doe',
                'products' => ['Lorem', 'Ipsum', 'Dolor'],
                'discount' => false,
            ]),
        );
    }

    /**
     * Email around the columns of its middle section.
     */
    private static function email(string $columns, ?string $footer = null): string
    {
        $footer ??= '<x-mj-section><x-mj-column>'
            .'<x-mj-text align="center" color="#888888" font-size="11px">123 Main Street</x-mj-text>'
            .'</x-mj-column></x-mj-section>';

        return '<x-mjml lang="en"><x-mj-body background-color="#ffffff">'
            .self::header()."<x-mj-section>{$columns}</x-mj-section>{$footer}"
            .'</x-mj-body></x-mjml>';
    }

    /**
     * Section the email starts with.
     */
    private static function header(): string
    {
        return '<x-mj-section padding-bottom="0"><x-mj-column>'
            .'<x-mj-text font-size="20px">Hello {{ $name }},</x-mj-text>'
            .'</x-mj-column></x-mj-section>';
    }
}
