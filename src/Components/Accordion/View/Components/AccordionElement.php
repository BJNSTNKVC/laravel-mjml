<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Accordion\View\Components;

use Bjnstnkvc\Mjml\Concerns\LeavesOutText;
use Bjnstnkvc\Mjml\View\BodyComponent;
use Bjnstnkvc\Mjml\View\Component;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Override;

class AccordionElement extends BodyComponent
{
    use LeavesOutText;

    /**
     * Create a new component instance.
     *
     * @param  string|null  $backgroundColor  Color behind the element.
     * @param  string|null  $border  Border below the title and the text.
     * @param  string|null  $cssClass  CSS classes of the row.
     * @param  string|null  $fontFamily  Fonts of the text, in order of preference.
     * @param  string|null  $iconAlign  Vertical alignment of the icon.
     * @param  string|null  $iconHeight  Height of the icon.
     * @param  string|null  $iconPosition  Side of the title the icon is on.
     * @param  string|null  $iconUnwrappedAlt  Text shown in place of the closing icon.
     * @param  string|null  $iconUnwrappedUrl  Address of the icon that closes the element.
     * @param  string|null  $iconWidth  Width of the icon.
     * @param  string|null  $iconWrappedAlt  Text shown in place of the opening icon.
     * @param  string|null  $iconWrappedUrl  Address of the icon that opens the element.
     */
    public function __construct(
        public readonly ?string $backgroundColor = null,
        public readonly ?string $border = null,
        public readonly ?string $cssClass = null,
        public readonly ?string $fontFamily = null,
        public readonly ?string $iconAlign = null,
        public readonly ?string $iconHeight = null,
        public readonly ?string $iconPosition = null,
        public readonly ?string $iconUnwrappedAlt = null,
        public readonly ?string $iconUnwrappedUrl = null,
        public readonly ?string $iconWidth = null,
        public readonly ?string $iconWrappedAlt = null,
        public readonly ?string $iconWrappedUrl = null,
    ) {
        //
    }

    /**
     * Get the view that represents the component.
     */
    #[Override]
    public function render(): View
    {
        $attributes = $this->childAttributes();
        $hasTitle = $this->child('mj-accordion-title') instanceof Component;
        $hasText = $this->child('mj-accordion-text') instanceof Component;

        return $this->view('mjml::accordion-element', [
            'emptyTitle' => $hasTitle ? null : AccordionTitle::resolve($attributes),
            'emptyText' => $hasText ? null : AccordionText::resolve($attributes),
        ]);
    }

    /**
     * Attributes the components directly inside this one take over.
     *
     * @return array<string, string>
     */
    #[Override]
    protected function childAttributes(): array
    {
        $attributes = [
            'border' => $this->border,
            'fontFamily' => $this->contentFont(),
            'iconAlign' => $this->iconAlign,
            'iconHeight' => $this->iconHeight,
            'iconPosition' => $this->iconPosition,
            'iconUnwrappedAlt' => $this->iconUnwrappedAlt,
            'iconUnwrappedUrl' => $this->iconUnwrappedUrl,
            'iconWidth' => $this->iconWidth,
            'iconWrappedAlt' => $this->iconWrappedAlt,
            'iconWrappedUrl' => $this->iconWrappedUrl,
        ];

        return Arr::whereNotNull($attributes);
    }

    /**
     * Fonts of the title and text, or else the accordion's.
     */
    private function contentFont(): ?string
    {
        if (filled($this->fontFamily)) {
            return $this->fontFamily;
        }

        $font = $this->closest(Accordion::class)?->fontFamily;

        return filled($font) ? $font : null;
    }
}
