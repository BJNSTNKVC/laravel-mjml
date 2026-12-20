<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\View;

use Bjnstnkvc\Mjml\Tests\Fixtures\Examples\Email\View\Components\Image;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Bjnstnkvc\Mjml\View\Slot;
use Illuminate\Support\Facades\View;
use PHPUnit\Framework\Attributes\Test;

class SlotTest extends TestCase
{
    #[Test]
    public function it_renders_components_along_with_the_markup_around_them(): void
    {
        View::replaceNamespace('mjml', __DIR__.'/../../Fixtures/Examples/Email/resources/views');

        $slot = new Slot('One, placeholder, two', ['One', new Image, 'two']);

        $this->assertSame('One<img width="600">two', preg_replace('~\s+(?=two)~', '', $slot->toHtml()));
    }

    #[Test]
    public function it_leaves_out_components_with_a_tag(): void
    {
        View::replaceNamespace('mjml', __DIR__.'/../../Fixtures/Examples/Email/resources/views');

        $slot = new Slot('One, placeholder, two', ['One', (new Image)->withName('mj-image'), 'two']);

        $this->assertSame('Onetwo', $slot->without('mj-image')->toHtml());
        $this->assertStringContainsString('<img', $slot->without('mj-text')->toHtml());
        $this->assertStringContainsString('<img', $slot->toHtml());
    }

    #[Test]
    public function it_knows_whether_it_is_empty(): void
    {
        $this->assertTrue((new Slot('', []))->isEmpty());
        $this->assertFalse((new Slot('placeholder', [new Image]))->isEmpty());
    }
}
