<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Accordion\View\Components;

use Bjnstnkvc\Mjml\Components\Accordion\Enums\Icon;
use Bjnstnkvc\Mjml\Concerns\LeavesOutText;
use Bjnstnkvc\Mjml\View\BodyComponent;
use Illuminate\Contracts\View\View;
use Override;

class Accordion extends BodyComponent
{
    use LeavesOutText;

    /**
     * Create a new component instance.
     *
     * @param  string|null  $align  Horizontal alignment of the cell around the accordion.
     * @param  string  $border  Border around the accordion and between its parts.
     * @param  string|null  $containerBackgroundColor  Color behind the cell around the accordion.
     * @param  string|null  $cssClass  CSS classes of the cell around the accordion.
     * @param  string  $fontFamily  Fonts of the text, in order of preference.
     * @param  string  $iconAlign  Vertical alignment of the icons.
     * @param  string  $iconHeight  Height of the icons.
     * @param  string  $iconPosition  Side of the titles the icons are on.
     * @param  string  $iconUnwrappedAlt  Text shown in place of the closing icon.
     * @param  string|null  $iconUnwrappedUrl  Address of the icon that closes an element.
     * @param  string  $iconWidth  Width of the icons.
     * @param  string  $iconWrappedAlt  Text shown in place of the opening icon.
     * @param  string|null  $iconWrappedUrl  Address of the icon that opens an element.
     * @param  string  $padding  Space around the accordion.
     * @param  string|null  $paddingBottom  Space below the accordion.
     * @param  string|null  $paddingLeft  Space left of the accordion.
     * @param  string|null  $paddingRight  Space right of the accordion.
     * @param  string|null  $paddingTop  Space above the accordion.
     */
    public function __construct(
        public readonly ?string $align = null,
        public readonly string $border = '2px solid black',
        public readonly ?string $containerBackgroundColor = null,
        public readonly ?string $cssClass = null,
        public readonly string $fontFamily = 'Ubuntu, Helvetica, Arial, sans-serif',
        public readonly string $iconAlign = 'middle',
        public readonly string $iconHeight = '32px',
        public readonly string $iconPosition = 'right',
        public readonly string $iconUnwrappedAlt = '-',
        public readonly ?string $iconUnwrappedUrl = null,
        public readonly string $iconWidth = '32px',
        public readonly string $iconWrappedAlt = '+',
        public readonly ?string $iconWrappedUrl = null,
        public readonly string $padding = '10px 25px',
        public readonly ?string $paddingBottom = null,
        public readonly ?string $paddingLeft = null,
        public readonly ?string $paddingRight = null,
        public readonly ?string $paddingTop = null,
    ) {
        //
    }

    /**
     * Get the view that represents the component.
     */
    #[Override]
    public function render(): View
    {
        return $this->view('mjml::accordion');
    }

    /**
     * Styles every component with this tag adds to the head.
     */
    #[Override]
    public function headStyle(string $breakpoint): string
    {
        return <<<'CSS'
            noinput.mj-accordion-checkbox { display: block !important; }
            @media yahoo, only screen and (min-width:0) {
                .mj-accordion-element { display: block; }
                .mj-accordion-checkbox[type="checkbox"], .mj-accordion-less { display: none !important; }
                .mj-accordion-checkbox[type="checkbox"] + * .mj-accordion-title { cursor: pointer; touch-action: manipulation; -webkit-user-select: none; -moz-user-select: none; user-select: none; }
                .mj-accordion-checkbox[type="checkbox"] + * .mj-accordion-content { overflow: hidden; display: none; }
                .mj-accordion-checkbox[type="checkbox"] + * .mj-accordion-more { display: block !important; }
                .mj-accordion-checkbox:checked + * .mj-accordion-content { display: block; }
                .mj-accordion-checkbox:checked + * .mj-accordion-more { display: none !important; }
                .mj-accordion-checkbox:checked + * .mj-accordion-less { display: block !important; }
            }
            .moz-text-html input.mj-accordion-checkbox + * .mj-accordion-title { cursor: auto; touch-action: auto; -webkit-user-select: auto; -moz-user-select: auto; user-select: auto; }
            .moz-text-html input.mj-accordion-checkbox + * .mj-accordion-content { overflow: hidden; display: block; }
            .moz-text-html input.mj-accordion-checkbox + * .mj-accordion-ico { display: none; }
            @goodbye { @gmail }
            CSS;
    }

    /**
     * Attributes the components directly inside this one take over.
     *
     * @return array<string, string>
     */
    #[Override]
    protected function childAttributes(): array
    {
        return [
            'border' => $this->border,
            'iconAlign' => $this->iconAlign,
            'iconHeight' => $this->iconHeight,
            'iconPosition' => $this->iconPosition,
            'iconUnwrappedAlt' => $this->iconUnwrappedAlt,
            'iconUnwrappedUrl' => $this->iconUnwrappedUrl ?? Icon::Minus->url(),
            'iconWidth' => $this->iconWidth,
            'iconWrappedAlt' => $this->iconWrappedAlt,
            'iconWrappedUrl' => $this->iconWrappedUrl ?? Icon::Plus->url(),
        ];
    }
}
