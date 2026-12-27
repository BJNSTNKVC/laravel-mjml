<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Hero\View\Components;

use Bjnstnkvc\Mjml\Concerns\LeavesOutText;
use Bjnstnkvc\Mjml\Enums\Side;
use Bjnstnkvc\Mjml\Helpers\Number;
use Bjnstnkvc\Mjml\View\BodyComponent;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Override;

class Hero extends BodyComponent
{
    use LeavesOutText;

    /**
     * Create a new component instance.
     *
     * @param  string|null  $align  Side the contents float to.
     * @param  string  $backgroundColor  Color behind the contents.
     * @param  string|null  $backgroundHeight  Height of the background image.
     * @param  string  $backgroundPosition  Position of the background image.
     * @param  string|null  $backgroundUrl  Address of the background image.
     * @param  string|null  $backgroundWidth  Width of the background image.
     * @param  string|null  $borderRadius  Roundness of the corners.
     * @param  string|null  $cssClass  CSS classes of the outermost tag.
     * @param  string  $height  Height of the hero, in pixels.
     * @param  string|null  $innerBackgroundColor  Color behind the contents, inside the padding.
     * @param  string|null  $innerPadding  Space around the contents, inside their color.
     * @param  string|null  $innerPaddingBottom  Space below the contents, inside their color.
     * @param  string|null  $innerPaddingLeft  Space left of the contents, inside their color.
     * @param  string|null  $innerPaddingRight  Space right of the contents, inside their color.
     * @param  string|null  $innerPaddingTop  Space above the contents, inside their color.
     * @param  string  $mode  Whether the height follows the image.
     * @param  string  $padding  Space around the contents.
     * @param  string|null  $paddingBottom  Space below the contents.
     * @param  string|null  $paddingLeft  Space left of the contents.
     * @param  string|null  $paddingRight  Space right of the contents.
     * @param  string|null  $paddingTop  Space above the contents.
     * @param  string  $verticalAlign  Vertical alignment of the contents.
     * @param  string|null  $width  Width of the contents.
     */
    public function __construct(
        public readonly ?string $align = null,
        public readonly string $backgroundColor = '#ffffff',
        public readonly ?string $backgroundHeight = null,
        public readonly string $backgroundPosition = 'center center',
        public readonly ?string $backgroundUrl = null,
        public readonly ?string $backgroundWidth = null,
        public readonly ?string $borderRadius = null,
        public readonly ?string $cssClass = null,
        public readonly string $height = '0px',
        public readonly ?string $innerBackgroundColor = null,
        public readonly ?string $innerPadding = null,
        public readonly ?string $innerPaddingBottom = null,
        public readonly ?string $innerPaddingLeft = null,
        public readonly ?string $innerPaddingRight = null,
        public readonly ?string $innerPaddingTop = null,
        public readonly string $mode = 'fixed-height',
        public readonly string $padding = '0px',
        public readonly ?string $paddingBottom = null,
        public readonly ?string $paddingLeft = null,
        public readonly ?string $paddingRight = null,
        public readonly ?string $paddingTop = null,
        public readonly string $verticalAlign = 'top',
        public readonly ?string $width = null,
    ) {
        //
    }

    /**
     * Get the view that represents the component.
     */
    #[Override]
    public function render(): View
    {
        $isFluid = $this->mode === 'fluid-height';

        return $this->view('mjml::hero', [
            'isFluid' => $isFluid,
            'background' => $this->background(),
            'fixedHeight' => $isFluid ? null : $this->boxHeight(),
        ]);
    }

    /**
     * Width this component leaves for its children, in pixels.
     */
    #[Override]
    public function innerWidth(): float
    {
        return $this->containerWidth() - $this->spacing();
    }

    /**
     * Height left by the padding, in whole pixels.
     */
    public function boxHeight(): ?int
    {
        $height = Number::parse($this->height);

        if ($height === null) {
            return null;
        }

        return $height - $this->paddingSize(Side::Top) - $this->paddingSize(Side::Bottom);
    }

    /**
     * Height of the image in whole percent of its width.
     */
    public function backgroundRatio(): ?int
    {
        $width = Number::parse($this->backgroundWidth);
        $height = Number::parse($this->backgroundHeight);

        if ($width === null || $width === 0 || $height === null) {
            return null;
        }

        return (int) Number::round($height / $width * 100);
    }

    /**
     * Color and image behind the contents.
     */
    private function background(): string
    {
        if (blank($this->backgroundUrl)) {
            return $this->backgroundColor;
        }

        $image = "url('{$this->backgroundUrl}') no-repeat {$this->backgroundPosition} / cover";

        return Str::ltrim("{$this->backgroundColor} {$image}");
    }
}
