<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\View;

use Bjnstnkvc\Mjml\Enums\Side;
use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\Concerns\RendersExamples;
use Bjnstnkvc\Mjml\Tests\Fixtures\Examples\Email\View\Components\Section;
use Bjnstnkvc\Mjml\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class ComponentTest extends TestCase
{
    use ComparesWithMjml;
    use RendersExamples;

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
        $this->assertSame(5, Section::resolve(['padding-left' => '5px'])->paddingSize(Side::Left));
        $this->assertSame(2, Section::resolve(['padding-left' => '5px', 'paddingLeft' => '2px'])->paddingSize(Side::Left));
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
}
