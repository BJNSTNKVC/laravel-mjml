<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Fixtures\Examples\Email\View\Components;

use Bjnstnkvc\Mjml\View\BodyComponent;
use Illuminate\Contracts\View\View;
use Override;

class Text extends BodyComponent
{
    /**
     * Create a new component instance.
     *
     * @param  string  $align  Alignment of the text.
     * @param  string  $color  Color of the text.
     * @param  string|null  $cssClass  CSS classes of the cell.
     * @param  string  $fontFamily  Font of the text.
     * @param  string  $fontSize  Size of the text, in pixels.
     * @param  string  $lineHeight  Space between the lines.
     * @param  string  $padding  Space around the text.
     */
    public function __construct(
        public readonly string $align = 'left',
        public readonly string $color = '#000000',
        public readonly ?string $cssClass = null,
        public readonly string $fontFamily = 'Ubuntu, Helvetica, Arial, sans-serif',
        public readonly string $fontSize = '13px',
        public readonly string $lineHeight = '1',
        public readonly string $padding = '10px 25px',
    ) {
        //
    }

    /**
     * Get the view that represents the component.
     */
    #[Override]
    public function render(): View
    {
        return $this->view('mjml::text');
    }
}
