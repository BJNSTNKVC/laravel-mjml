<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\View;

use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\Concerns\RendersExamples;
use Bjnstnkvc\Mjml\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class DefaultsTest extends TestCase
{
    use ComparesWithMjml;
    use RendersExamples;

    #[Test]
    public function it_picks_the_attributes_that_win_as_mjml_does(): void
    {
        $official = $this->fixture('defaults.html');
        $html = $this->html($this->components($this->fixture('defaults.mjml')));

        $this->assertCount(2, $this->widths($official));
        $this->assertSame($this->widths($official), $this->widths($html));

        $this->assertCount(10, $this->texts($official));
        $this->assertSame($this->texts($official), $this->texts($html));
    }

    #[Test]
    public function it_applies_to_a_body_written_before_the_head(): void
    {
        $html = $this->html(<<<'BLADE'
            @extends('inherited')
            @section('content') <x-mj-image /><x-mj-image width="80px" /> @endsection
            @section('head') <x-mj-attributes><x-mj-image :width="$width" /></x-mj-attributes> @endsection
            BLADE, ['width' => 120]);

        $this->assertSame([120, 80], $this->widths($html));
    }

    #[Test]
    public function it_keeps_the_defaults_of_one_email_out_of_the_next(): void
    {
        $head = '<x-mj-head><x-mj-attributes><x-mj-image width="120px" /></x-mj-attributes></x-mj-head>';

        $this->assertSame([120, 600], $this->widths($this->html(
            "<x-mjml>{$head}<x-mj-image /></x-mjml><x-mjml><x-mj-image /></x-mjml>",
        )));
    }

    #[Test]
    public function it_reads_only_the_first_head(): void
    {
        $head = fn (int $width): string => "<x-mj-head><x-mj-attributes><x-mj-image width=\"{$width}px\" /></x-mj-attributes></x-mj-head>";

        $this->assertSame([120], $this->widths($this->html("<x-mjml>{$head(120)}{$head(80)}<x-mj-image /></x-mjml>")));
    }

    #[Test]
    public function it_leaves_out_the_head(): void
    {
        $html = $this->html(
            '<x-mjml><x-mj-head><x-mj-attributes><x-mj-all width="120px" /></x-mj-attributes><x-mj-image /></x-mj-head><x-mj-image /></x-mjml>',
        );

        $this->assertSame([600, 120], $this->widths($html));
    }
}
