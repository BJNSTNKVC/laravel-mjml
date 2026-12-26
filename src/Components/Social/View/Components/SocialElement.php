<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Social\View\Components;

use Bjnstnkvc\Mjml\Components\Social\Enums\Network;
use Bjnstnkvc\Mjml\Helpers\Number;
use Bjnstnkvc\Mjml\View\BodyComponent;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Override;

class SocialElement extends BodyComponent
{
    /**
     * Ending of the names that link to the address itself.
     */
    private const string WITHOUT_SHARING = '-noshare';

    /**
     * Create a new component instance.
     *
     * @param  string  $align  Horizontal alignment of the text.
     * @param  string  $alt  Text shown in place of the icon.
     * @param  string|null  $backgroundColor  Color behind the icon.
     * @param  string  $border  Border of the icon.
     * @param  string  $borderRadius  Rounding of the corners of the icon.
     * @param  string  $color  Color of the text.
     * @param  string|null  $cssClass  CSS classes of the row.
     * @param  string  $fontFamily  Fonts of the text, in order of preference.
     * @param  string  $fontSize  Size of the text, in pixels.
     * @param  string|null  $fontStyle  Style of the text.
     * @param  string|null  $fontWeight  Thickness of the text.
     * @param  string|null  $href  Address to share or link to.
     * @param  string|null  $iconHeight  Height of the icon.
     * @param  string|null  $iconPadding  Space around the icon, inside its color.
     * @param  string  $iconPosition  Side of the text the icon is on.
     * @param  string|null  $iconSize  Width of the icon.
     * @param  string  $lineHeight  Space between the lines.
     * @param  string|null  $name  Name of the network.
     * @param  string  $padding  Space around the icon.
     * @param  string|null  $paddingBottom  Space below the icon.
     * @param  string|null  $paddingLeft  Space left of the icon.
     * @param  string|null  $paddingRight  Space right of the icon.
     * @param  string|null  $paddingTop  Space above the icon.
     * @param  string|null  $rel  Relationship of the linked page to the email.
     * @param  string|null  $sizes  Widths the icon is shown at, by screen.
     * @param  string|null  $src  Address of the icon.
     * @param  string|null  $srcset  Addresses of the icon in other sizes.
     * @param  string  $target  Window the link opens in.
     * @param  string  $textDecoration  Lines drawn through, over or under the text.
     * @param  string  $textPadding  Space around the text.
     * @param  string|null  $title  Text shown on hover.
     * @param  string  $verticalAlign  Vertical alignment of the icon.
     */
    public function __construct(
        public readonly string $align = 'left',
        public readonly string $alt = '',
        public readonly ?string $backgroundColor = null,
        public readonly string $border = '0',
        public readonly string $borderRadius = '3px',
        public readonly string $color = '#000000',
        public readonly ?string $cssClass = null,
        public readonly string $fontFamily = 'Ubuntu, Helvetica, Arial, sans-serif',
        public readonly string $fontSize = '13px',
        public readonly ?string $fontStyle = null,
        public readonly ?string $fontWeight = null,
        public readonly ?string $href = null,
        public readonly ?string $iconHeight = null,
        public readonly ?string $iconPadding = null,
        public readonly string $iconPosition = 'left',
        public readonly ?string $iconSize = null,
        public readonly string $lineHeight = '1',
        public readonly ?string $name = null,
        public readonly string $padding = '4px',
        public readonly ?string $paddingBottom = null,
        public readonly ?string $paddingLeft = null,
        public readonly ?string $paddingRight = null,
        public readonly ?string $paddingTop = null,
        public readonly ?string $rel = null,
        public readonly ?string $sizes = null,
        public readonly ?string $src = null,
        public readonly ?string $srcset = null,
        public readonly string $target = '_blank',
        public readonly string $textDecoration = 'none',
        public readonly string $textPadding = '4px 4px 4px 0',
        public readonly ?string $title = null,
        public readonly string $verticalAlign = 'middle',
    ) {
        //
    }

    /**
     * Get the view that represents the component.
     */
    #[Override]
    public function render(): View
    {
        $width = filled($this->iconSize) ? $this->iconSize : null;
        $height = filled($this->iconHeight) ? $this->iconHeight : $width;

        return $this->view('mjml::social-element', [
            'cellWidth' => $width,
            'cellHeight' => $height,
            'imageWidth' => Number::parse($width),
        ]);
    }

    /**
     * Address the icon and text link to.
     */
    public function link(): ?string
    {
        if (blank($this->href)) {
            return null;
        }

        if (Str::endsWith((string) $this->name, self::WITHOUT_SHARING)) {
            return $this->href;
        }

        return $this->network()?->shareUrl($this->href) ?? $this->href;
    }

    /**
     * Address of the icon.
     */
    public function icon(): ?string
    {
        return filled($this->src) ? $this->src : $this->network()?->iconUrl();
    }

    /**
     * Color behind the icon.
     */
    public function iconColor(): ?string
    {
        return filled($this->backgroundColor) ? $this->backgroundColor : $this->network()?->color();
    }

    /**
     * Network with the name of this component.
     */
    private function network(): ?Network
    {
        $name = Str::chopEnd((string) $this->name, self::WITHOUT_SHARING);

        return Network::tryFrom($name);
    }
}
