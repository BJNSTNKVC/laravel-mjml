<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Wrapper\View\Components;

use Bjnstnkvc\Mjml\Components\Section\View\Components\Section;
use Override;

class Wrapper extends Section
{
    /**
     * Create a new component instance.
     *
     * @param  string|null  $backgroundColor  Color behind the sections.
     * @param  string  $backgroundPosition  Position of the background image.
     * @param  string|null  $backgroundPositionX  Horizontal position of the background image.
     * @param  string|null  $backgroundPositionY  Vertical position of the background image.
     * @param  string  $backgroundRepeat  Whether the background image repeats.
     * @param  string  $backgroundSize  Size of the background image.
     * @param  string|null  $backgroundUrl  Address of the background image.
     * @param  string|null  $border  Border around the wrapper.
     * @param  string|null  $borderBottom  Border below the wrapper.
     * @param  string|null  $borderLeft  Border left of the wrapper.
     * @param  string|null  $borderRadius  Roundness of the corners.
     * @param  string|null  $borderRight  Border right of the wrapper.
     * @param  string|null  $borderTop  Border above the wrapper.
     * @param  string|null  $cssClass  CSS classes of the outermost tag.
     * @param  string  $direction  Direction the contents are laid out in.
     * @param  string|null  $fullWidth  Whether the background spans the whole screen.
     * @param  string|null  $gap  Space between the sections.
     * @param  string  $padding  Space around the sections.
     * @param  string|null  $paddingBottom  Space below the sections.
     * @param  string|null  $paddingLeft  Space left of the sections.
     * @param  string|null  $paddingRight  Space right of the sections.
     * @param  string|null  $paddingTop  Space above the sections.
     * @param  string  $textAlign  Alignment of the contents.
     */
    public function __construct(
        ?string $backgroundColor = null,
        string $backgroundPosition = 'top center',
        ?string $backgroundPositionX = null,
        ?string $backgroundPositionY = null,
        string $backgroundRepeat = 'repeat',
        string $backgroundSize = 'auto',
        ?string $backgroundUrl = null,
        ?string $border = null,
        ?string $borderBottom = null,
        ?string $borderLeft = null,
        ?string $borderRadius = null,
        ?string $borderRight = null,
        ?string $borderTop = null,
        ?string $cssClass = null,
        string $direction = 'ltr',
        ?string $fullWidth = null,
        public readonly ?string $gap = null,
        string $padding = '20px 0',
        ?string $paddingBottom = null,
        ?string $paddingLeft = null,
        ?string $paddingRight = null,
        ?string $paddingTop = null,
        string $textAlign = 'center',
    ) {
        parent::__construct(
            backgroundColor: $backgroundColor,
            backgroundPosition: $backgroundPosition,
            backgroundPositionX: $backgroundPositionX,
            backgroundPositionY: $backgroundPositionY,
            backgroundRepeat: $backgroundRepeat,
            backgroundSize: $backgroundSize,
            backgroundUrl: $backgroundUrl,
            border: $border,
            borderBottom: $borderBottom,
            borderLeft: $borderLeft,
            borderRadius: $borderRadius,
            borderRight: $borderRight,
            borderTop: $borderTop,
            cssClass: $cssClass,
            direction: $direction,
            fullWidth: $fullWidth,
            padding: $padding,
            paddingBottom: $paddingBottom,
            paddingLeft: $paddingLeft,
            paddingRight: $paddingRight,
            paddingTop: $paddingTop,
            textAlign: $textAlign,
        );
    }

    /**
     * View of the components inside.
     *
     * @return view-string
     */
    #[Override]
    protected function innerView(): string
    {
        return 'mjml::wrapper-sections';
    }
}
