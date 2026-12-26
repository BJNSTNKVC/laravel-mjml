<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Fixtures\Blade;

use Closure;
use Illuminate\View\Component;
use Illuminate\View\ComponentSlot;

class Wrap extends Component
{
    /**
     * Get the markup that represents the component.
     */
    public function render(): Closure
    {
        return function (array $data): string {
            /** @var ComponentSlot $slot */
            $slot = $data['slot'];

            return "<!-- wrap -->{$slot->toHtml()}";
        };
    }
}
