<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\View;

use Bjnstnkvc\Mjml\Tests\TestCase;
use Bjnstnkvc\Mjml\View\HeadComponent;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\View as Views;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\Test;

class HeadComponentTest extends TestCase
{
    #[Test]
    public function it_renders_nothing(): void
    {
        $component = new class extends HeadComponent {};

        $this->assertSame('', $component->toHtml());
    }

    #[Test]
    public function it_renders_the_view_of_a_component_that_has_one(): void
    {
        $component = new class extends HeadComponent
        {
            /**
             * Get the view that represents the component.
             */
            #[Override]
            public function render(): View
            {
                $path = dirname(__DIR__, 2).'/Fixtures/Modules/Panel/resources/views/panel.blade.php';

                return Views::file($path, ['slot' => 'Lorem ipsum']);
            }
        };

        $this->assertSame('<ul>Lorem ipsum</ul>', Str::trim($component->toHtml()));
    }
}
