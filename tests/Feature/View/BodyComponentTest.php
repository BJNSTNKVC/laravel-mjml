<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\View;

use Bjnstnkvc\Mjml\Enums\Side;
use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\Concerns\RendersExamples;
use Bjnstnkvc\Mjml\Tests\Fixtures\Examples\Email\View\Components\Column;
use Bjnstnkvc\Mjml\Tests\Fixtures\Examples\Email\View\Components\Section;
use Bjnstnkvc\Mjml\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class BodyComponentTest extends TestCase
{
    use ComparesWithMjml;
    use RendersExamples;

    #[Test]
    public function it_sizes_components_as_mjml_does(): void
    {
        $official = $this->widths($this->fixture('widths.html'));

        $this->assertCount(12, $official);
        $this->assertSame($official, $this->widths($this->html($this->components($this->fixture('widths.mjml')))));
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
    public function it_shares_the_width_without_components_of_the_head(): void
    {
        $column = '<x-mj-column><x-mj-image /></x-mj-column>';

        $this->assertSame(
            [300, 300],
            $this->widths($this->html("<x-mjml><x-mj-section>{$column}<x-mj-all />{$column}</x-mj-section></x-mjml>")),
        );
    }

    #[Test]
    public function it_takes_the_width_of_an_email_inside_a_component_of_the_head(): void
    {
        $this->assertSame(
            [600],
            $this->widths($this->html('<x-mjml><x-mj-body width="500px"><x-mj-head><x-mj-image /></x-mj-head></x-mj-body></x-mjml>')),
        );
    }

    /**
     * @param  array<string, string>  $attributes
     */
    #[Test]
    #[DataProvider('sides')]
    public function it_measures_one_side(array $attributes, Side $side, int $padding, int $border): void
    {
        $section = Section::resolve($attributes);

        $this->assertSame($padding, $section->paddingSize($side));
        $this->assertSame($border, $section->borderSize($side));
    }

    #[Test]
    public function it_joins_styles_that_have_a_value(): void
    {
        $this->assertSame(
            'border: 0; padding: ; margin: 0px auto;',
            (new Section)->styles(['border' => '0', 'color' => null, 'padding' => '', 'margin' => '0px auto']),
        );
        $this->assertSame('', (new Section)->styles(['color' => null]));
    }

    #[Test]
    #[DataProvider('classes')]
    public function it_names_the_classes_of_its_outlook_markup(?string $classes, string $expected): void
    {
        $this->assertSame($expected, Column::resolve(['cssClass' => $classes])->outlookClass());
    }

    #[Test]
    public function it_has_no_styles_for_its_outlook_cell(): void
    {
        $this->assertSame([], (new Section)->outlookStyles());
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
            'in a raw component' => [
                "<x-mjml><x-mj-section><x-mj-column><x-mj-raw><x-mj-image /></x-mj-raw></x-mj-column>{$column}</x-mj-section></x-mjml>",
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
            'in a component of the app that passes on attributes' => [
                '<x-mjml><x-padded /></x-mjml>',
                [450],
            ],
            'in a component of the app given attributes to pass on' => [
                '<x-mjml><x-padded padding-left="0" border-right="20px solid" /></x-mjml>',
                [530],
            ],
            'in a component of the app over the defaults of the email' => [
                '<x-mjml><x-mj-head><x-mj-attributes><x-mj-section padding-left="200px" border-left="10px solid" /></x-mj-attributes></x-mj-head><x-padded /></x-mjml>',
                [440],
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
     * Sections, with the padding and border on one side.
     *
     * @return array<string, array{array<string, string>, Side, int, int}>
     */
    public static function sides(): array
    {
        return [
            'shorthand' => [['padding' => '1px 2px 3px 4px', 'border' => '5px solid'], Side::Left, 4, 5],
            'a side of its own' => [['padding' => '1px', 'paddingLeft' => '2px', 'border' => '3px solid', 'borderLeft' => '4px solid'], Side::Left, 2, 4],
            'zero on a side' => [['padding' => '1px', 'paddingLeft' => '0', 'border' => '3px solid', 'borderLeft' => '0'], Side::Left, 0, 0],
            'no border on a side' => [['padding' => '1px', 'border' => '3px solid', 'borderLeft' => 'none'], Side::Left, 1, 0],
            'an empty side' => [['padding' => '1px', 'paddingLeft' => '', 'border' => '3px solid', 'borderLeft' => ''], Side::Left, 1, 3],
            'empty shorthand' => [['padding' => '', 'border' => ''], Side::Left, 0, 0],
            'a side without an attribute' => [['padding' => '1px 2px'], Side::Top, 1, 0],
        ];
    }

    /**
     * CSS classes of a component and of its Outlook markup.
     *
     * @return array<string, array{string|null, string}>
     */
    public static function classes(): array
    {
        return [
            'none' => [null, ''],
            'empty' => ['', ''],
            'one' => ['wide', 'wide-outlook'],
            'more than one' => ['first wide', 'first-outlook wide-outlook'],
        ];
    }
}
