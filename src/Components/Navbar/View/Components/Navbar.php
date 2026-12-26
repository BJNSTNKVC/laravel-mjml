<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Navbar\View\Components;

use Bjnstnkvc\Mjml\Concerns\LeavesOutText;
use Bjnstnkvc\Mjml\Helpers\Breakpoint;
use Bjnstnkvc\Mjml\View\BodyComponent;
use Illuminate\Contracts\View\View;
use Override;

class Navbar extends BodyComponent
{
    use LeavesOutText;

    /**
     * Create a new component instance.
     *
     * @param  string  $align  Horizontal alignment of the links.
     * @param  string|null  $baseUrl  Address the links start with.
     * @param  string|null  $containerBackgroundColor  Color behind the cell around the links.
     * @param  string|null  $cssClass  CSS classes of the cell around the links.
     * @param  string|null  $hamburger  Whether phones show an icon that opens the links.
     * @param  string  $icoAlign  Horizontal alignment of the icon.
     * @param  string  $icoClose  Icon that closes the links.
     * @param  string  $icoColor  Color of the icon.
     * @param  string  $icoFontFamily  Fonts of the icon, in order of preference.
     * @param  string  $icoFontSize  Size of the icon.
     * @param  string  $icoLineHeight  Height of the line the icon is on.
     * @param  string  $icoOpen  Icon that opens the links.
     * @param  string  $icoPadding  Space around the icon.
     * @param  string|null  $icoPaddingBottom  Space below the icon.
     * @param  string|null  $icoPaddingLeft  Space left of the icon.
     * @param  string|null  $icoPaddingRight  Space right of the icon.
     * @param  string|null  $icoPaddingTop  Space above the icon.
     * @param  string  $icoTextDecoration  Lines drawn through, over or under the icon.
     * @param  string  $icoTextTransform  Capitalization of a text used as the icon.
     * @param  string|null  $padding  Space around the links.
     * @param  string|null  $paddingBottom  Space below the links.
     * @param  string|null  $paddingLeft  Space left of the links.
     * @param  string|null  $paddingRight  Space right of the links.
     * @param  string|null  $paddingTop  Space above the links.
     */
    public function __construct(
        public readonly string $align = 'center',
        public readonly ?string $baseUrl = null,
        public readonly ?string $containerBackgroundColor = null,
        public readonly ?string $cssClass = null,
        public readonly ?string $hamburger = null,
        public readonly string $icoAlign = 'center',
        public readonly string $icoClose = '⊗',
        public readonly string $icoColor = '#000000',
        public readonly string $icoFontFamily = 'Ubuntu, Helvetica, Arial, sans-serif',
        public readonly string $icoFontSize = '30px',
        public readonly string $icoLineHeight = '30px',
        public readonly string $icoOpen = '☰',
        public readonly string $icoPadding = '10px',
        public readonly ?string $icoPaddingBottom = null,
        public readonly ?string $icoPaddingLeft = null,
        public readonly ?string $icoPaddingRight = null,
        public readonly ?string $icoPaddingTop = null,
        public readonly string $icoTextDecoration = 'none',
        public readonly string $icoTextTransform = 'uppercase',
        public readonly ?string $padding = null,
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
        return $this->view('mjml::navbar', [
            'folds' => in_array($this->hamburger, ['hamburger', 'true'], true),
            'checkbox' => bin2hex(random_bytes(8)),
        ]);
    }

    /**
     * Styles every component with this tag adds to the head.
     */
    #[Override]
    public function headStyle(string $breakpoint): string
    {
        $lower = Breakpoint::lower($breakpoint);

        return <<<CSS
            noinput.mj-menu-checkbox { display: block !important; max-height: none !important; visibility: visible !important; }
            @media only screen and (max-width:{$lower}) {
                .mj-menu-checkbox[type="checkbox"] ~ .mj-inline-links { display: none !important; }
                .mj-menu-checkbox[type="checkbox"]:checked ~ .mj-inline-links,
                .mj-menu-checkbox[type="checkbox"] ~ .mj-menu-trigger { display: block !important; max-width: none !important; max-height: none !important; font-size: inherit !important; }
                .mj-menu-checkbox[type="checkbox"] ~ .mj-inline-links > a { display: block !important; }
                .mj-menu-checkbox[type="checkbox"]:checked ~ .mj-menu-trigger .mj-menu-icon-close { display: block !important; }
                .mj-menu-checkbox[type="checkbox"]:checked ~ .mj-menu-trigger .mj-menu-icon-open { display: none !important; }
            }
            CSS;
    }
}
