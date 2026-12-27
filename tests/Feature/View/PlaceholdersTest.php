<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\View;

use Bjnstnkvc\Mjml\Tests\Fixtures\Examples\Email\View\Components\Image;
use Bjnstnkvc\Mjml\Tests\Fixtures\Examples\Email\View\Components\Mjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Bjnstnkvc\Mjml\View\Component;
use Bjnstnkvc\Mjml\View\Placeholders;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Illuminate\View\ComponentSlot;
use LogicException;
use Override;
use PHPUnit\Framework\Attributes\Test;

class PlaceholdersTest extends TestCase
{
    /**
     * Find the views of the example components.
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        View::replaceNamespace('mjml', __DIR__.'/../../Fixtures/Examples/Email/resources/views');
    }

    #[Test]
    public function it_splits_markup_into_text_and_components(): void
    {
        $placeholders = new Placeholders;
        $image = new Image;

        $this->assertSame(
            ['One', $image, $image, '0'],
            $placeholders->split('One'.$placeholders->hold($image).$placeholders->hold($image).'0'),
        );
        $this->assertSame([], $placeholders->split(''));
    }

    #[Test]
    public function it_leaves_only_components_and_comments(): void
    {
        $placeholders = new Placeholders;
        $image = $placeholders->hold(new Image);

        $this->assertSame(
            "{$image}<!-- Two\nlines --><!--[if mso]><b>Three</b><![endif]-->{$image}",
            Placeholders::strip("One{$image}<p><!-- Two\nlines --></p><!--[if mso]><b>Three</b><![endif]-->{$image} four"),
        );
        $this->assertSame('', Placeholders::strip('<p>One</p>'));
    }

    #[Test]
    public function it_uses_a_component_more_than_once_in_an_email(): void
    {
        $image = $this->render(new Image);

        $this->assertSame(2, Str::substrCount($this->render(new Mjml, $image.$image), '<img'));
    }

    #[Test]
    public function it_lets_go_of_components_once_their_email_is_rendered(): void
    {
        $image = $this->render(new Image);

        $this->render(new Mjml, $image);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Render it again');

        $this->render(new Mjml, $image);
    }

    #[Test]
    public function it_keeps_components_of_an_email_that_is_still_being_written(): void
    {
        $image = $this->render(new Image);

        $this->render(new Mjml, $this->render(new Image));

        $this->assertStringContainsString('<img', $this->render(new Mjml, $image));
    }

    /**
     * Render a component as Blade does.
     */
    private function render(Component $component, string $slot = ''): string
    {
        $component->withName(Str::kebab(Str::afterLast($component::class, '\\')));

        $html = $component->resolveView()([...$component->data(), 'slot' => new ComponentSlot($slot)]);

        $this->assertInstanceOf(Htmlable::class, $html);

        return $html->toHtml();
    }
}
