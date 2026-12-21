<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\View;

use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\Concerns\RendersExamples;
use Bjnstnkvc\Mjml\Tests\Fixtures\Examples\Email\View\Components\Column;
use Bjnstnkvc\Mjml\Tests\Fixtures\Examples\Email\View\Components\Section;
use Bjnstnkvc\Mjml\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class ComponentTest extends TestCase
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

    #[Test]
    public function it_reads_attributes_as_mjml_does(): void
    {
        $official = $this->fixture('attributes.html');
        $html = $this->html($this->components($this->fixture('attributes.mjml')));

        $this->assertCount(8, $this->widths($official));
        $this->assertSame($this->widths($official), $this->widths($html));

        $this->assertCount(6, $this->texts($official));
        $this->assertSame($this->texts($official), $this->texts($html));
    }

    #[Test]
    #[DataProvider('values')]
    public function it_accepts_values_from_blade(string $attributes, string $expected): void
    {
        $this->assertStringContainsString(
            $expected,
            $this->html("<x-mjml><x-mj-image {$attributes} /></x-mjml>", ['title' => 'Tom & "Jerry"']),
        );
    }

    #[Test]
    public function it_takes_attributes_by_the_names_they_were_written_with(): void
    {
        $this->assertSame(5, Section::resolve(['padding-left' => '5px'])->paddingSize('left'));
        $this->assertSame(2, Section::resolve(['padding-left' => '5px', 'paddingLeft' => '2px'])->paddingSize('left'));
    }

    #[Test]
    public function it_stops_blade_from_passing_on_the_attributes_it_takes(): void
    {
        $this->assertSame(
            ['border', 'borderLeft', 'borderRight', 'padding', 'paddingLeft', 'paddingRight', 'border-left', 'border-right', 'padding-left', 'padding-right'],
            Section::ignoredParameterNames(),
        );
    }

    /**
     * @param  array<string, string>  $attributes
     * @param  'top'|'right'|'bottom'|'left'  $side
     */
    #[Test]
    #[DataProvider('sides')]
    public function it_measures_one_side(array $attributes, string $side, int $padding, int $border): void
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
     * Attributes and what they become.
     *
     * @return array<string, array{string, string}>
     */
    public static function values(): array
    {
        $title = 'title="Tom &amp; &quot;Jerry&quot;"';

        return [
            'written with entities' => ['title="Tom &amp; &quot;Jerry&quot;"', $title],
            'echoed' => ['title="{{ $title }}"', $title],
            'bound' => [':title="$title"', $title],
            'a number' => [':width="300"', 'width="300"'],
            'null' => [':padding="null"', 'width="600"'],
            'true' => [':title="true"', 'title="true"'],
        ];
    }

    /**
     * Sections, with the padding and border on one side.
     *
     * @return array<string, array{array<string, string>, 'top'|'right'|'bottom'|'left', int, int}>
     */
    public static function sides(): array
    {
        return [
            'shorthand' => [['padding' => '1px 2px 3px 4px', 'border' => '5px solid'], 'left', 4, 5],
            'a side of its own' => [['padding' => '1px', 'paddingLeft' => '2px', 'border' => '3px solid', 'borderLeft' => '4px solid'], 'left', 2, 4],
            'zero on a side' => [['padding' => '1px', 'paddingLeft' => '0', 'border' => '3px solid', 'borderLeft' => '0'], 'left', 0, 0],
            'no border on a side' => [['padding' => '1px', 'border' => '3px solid', 'borderLeft' => 'none'], 'left', 1, 0],
            'an empty side' => [['padding' => '1px', 'paddingLeft' => '', 'border' => '3px solid', 'borderLeft' => ''], 'left', 1, 3],
            'empty shorthand' => [['padding' => '', 'border' => ''], 'left', 0, 0],
            'a side without an attribute' => [['padding' => '1px 2px'], 'top', 1, 0],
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
