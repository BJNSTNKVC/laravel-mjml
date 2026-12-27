<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\View;

use Bjnstnkvc\Mjml\Components\Raw\View\Components\Raw;
use Bjnstnkvc\Mjml\Components\Title\View\Components\Title;
use Bjnstnkvc\Mjml\Tests\Fixtures\Examples\Email\View\Components\Image;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Bjnstnkvc\Mjml\View\Slot;
use Illuminate\Support\Facades\View;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;

class SlotTest extends TestCase
{
    #[Test]
    public function it_renders_components_along_with_the_markup_around_them(): void
    {
        View::replaceNamespace('mjml', __DIR__.'/../../Fixtures/Examples/Email/resources/views');

        $slot = new Slot('One, placeholder, two', ['One', new Image, 'two']);

        $this->assertSame('One<img width="600">two', Str::replaceMatches('~\s+(?=two)~', '', $slot->toHtml()));
    }

    #[Test]
    public function it_gives_each_part_in_a_printable_form(): void
    {
        $image = new Image;

        [$text, $component] = (new Slot('<b>One</b>, placeholder', ['<b>One</b>', $image]))->parts();

        $this->assertSame('<b>One</b>', $text->toHtml());
        $this->assertSame($image, $component);
    }

    #[Test]
    public function it_leaves_everything_but_components_of_the_body_as_it_is(): void
    {
        $slot = new Slot('', []);

        $this->assertTrue($slot->leavesAsIs(new HtmlString('<!-- One -->')));
        $this->assertTrue($slot->leavesAsIs(new Title));
        $this->assertTrue($slot->leavesAsIs(new Raw));
        $this->assertFalse($slot->leavesAsIs(new Image));
    }

    #[Test]
    public function it_knows_whether_it_is_empty(): void
    {
        $this->assertTrue((new Slot('', []))->isEmpty());
        $this->assertFalse((new Slot('placeholder', [new Image]))->isEmpty());
    }
}
