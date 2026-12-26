<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Image\View\Components;

use Bjnstnkvc\Mjml\Helpers\Breakpoint;
use Bjnstnkvc\Mjml\View\BodyComponent;
use Illuminate\Contracts\View\View;
use Override;

class Image extends BodyComponent
{
    /**
     * Create a new component instance.
     *
     * @param  string  $align  Horizontal alignment of the image.
     * @param  string  $alt  Text shown in place of the image.
     * @param  string  $border  Border of the image.
     * @param  string|null  $borderBottom  Border below the image.
     * @param  string|null  $borderLeft  Border left of the image.
     * @param  string|null  $borderRadius  Rounding of the corners.
     * @param  string|null  $borderRight  Border right of the image.
     * @param  string|null  $borderTop  Border above the image.
     * @param  string|null  $containerBackgroundColor  Color behind the cell around the image.
     * @param  string|null  $cssClass  CSS classes of the cell around the image.
     * @param  string|null  $fluidOnMobile  Whether the image fills its column on phones.
     * @param  string  $fontSize  Size of the text shown in its place.
     * @param  string  $height  Height of the image.
     * @param  string|null  $href  Address the image links to.
     * @param  string|null  $maxHeight  Largest height of the image.
     * @param  string|null  $name  Name of the link.
     * @param  string  $padding  Space around the image.
     * @param  string|null  $paddingBottom  Space below the image.
     * @param  string|null  $paddingLeft  Space left of the image.
     * @param  string|null  $paddingRight  Space right of the image.
     * @param  string|null  $paddingTop  Space above the image.
     * @param  string|null  $rel  Relationship of the linked page to the email.
     * @param  string|null  $sizes  Widths the image is shown at, by screen.
     * @param  string|null  $src  Address of the image.
     * @param  string|null  $srcset  Addresses of the image in other sizes.
     * @param  string  $target  Window the link opens in.
     * @param  string|null  $title  Text shown on hover.
     * @param  string|null  $usemap  Name of the image map to use.
     * @param  string|null  $width  Width of the image, in pixels.
     */
    public function __construct(
        public readonly string $align = 'center',
        public readonly string $alt = '',
        public readonly string $border = '0',
        public readonly ?string $borderBottom = null,
        public readonly ?string $borderLeft = null,
        public readonly ?string $borderRadius = null,
        public readonly ?string $borderRight = null,
        public readonly ?string $borderTop = null,
        public readonly ?string $containerBackgroundColor = null,
        public readonly ?string $cssClass = null,
        public readonly ?string $fluidOnMobile = null,
        public readonly string $fontSize = '13px',
        public readonly string $height = 'auto',
        public readonly ?string $href = null,
        public readonly ?string $maxHeight = null,
        public readonly ?string $name = null,
        public readonly string $padding = '10px 25px',
        public readonly ?string $paddingBottom = null,
        public readonly ?string $paddingLeft = null,
        public readonly ?string $paddingRight = null,
        public readonly ?string $paddingTop = null,
        public readonly ?string $rel = null,
        public readonly ?string $sizes = null,
        public readonly ?string $src = null,
        public readonly ?string $srcset = null,
        public readonly string $target = '_blank',
        public readonly ?string $title = null,
        public readonly ?string $usemap = null,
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
        $isFluid = ! in_array($this->fluidOnMobile, [null, '', 'false'], true);

        return $this->view('mjml::image', [
            'class' => $isFluid ? 'mj-full-width-mobile' : null,
        ]);
    }

    /**
     * Width of the image, in whole pixels.
     */
    public function contentWidth(): int
    {
        $available = $this->boxWidth();
        $width = self::number($this->width);

        if ($width === null) {
            return $available;
        }

        return min($available, $width);
    }

    /**
     * Height of the image in classic Outlook.
     */
    public function outlookHeight(): ?string
    {
        if ($this->height === 'auto') {
            return $this->height;
        }

        $height = self::number($this->height);

        return $height === null ? null : (string) $height;
    }

    /**
     * Styles every component with this tag adds to the head.
     */
    #[Override]
    public function headStyle(string $breakpoint): string
    {
        $lower = Breakpoint::lower($breakpoint);

        return <<<CSS
            @media only screen and (max-width:{$lower}) {
                table.mj-full-width-mobile { width: 100% !important; }
                td.mj-full-width-mobile { width: auto !important; }
            }
            CSS;
    }

    /**
     * Whole number a size starts with.
     */
    private static function number(?string $size): ?int
    {
        $isNumber = preg_match('~^\s*[+-]?\d~', (string) $size) === 1;

        return $isNumber ? (int) $size : null;
    }
}
