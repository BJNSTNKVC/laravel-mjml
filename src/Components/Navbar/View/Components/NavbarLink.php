<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Navbar\View\Components;

use Bjnstnkvc\Mjml\View\BodyComponent;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Override;

class NavbarLink extends BodyComponent
{
    /**
     * Create a new component instance.
     *
     * @param  string  $color  Color of the text.
     * @param  string|null  $cssClass  CSS classes of the link.
     * @param  string  $fontFamily  Fonts of the text, in order of preference.
     * @param  string  $fontSize  Size of the text, in pixels.
     * @param  string|null  $fontStyle  Style of the text.
     * @param  string  $fontWeight  Thickness of the text.
     * @param  string|null  $href  Address to link to.
     * @param  string|null  $letterSpacing  Space between the letters.
     * @param  string  $lineHeight  Space between the lines.
     * @param  string|null  $name  Name of the link.
     * @param  string  $padding  Space around the text.
     * @param  string|null  $paddingBottom  Space below the text.
     * @param  string|null  $paddingLeft  Space left of the text.
     * @param  string|null  $paddingRight  Space right of the text.
     * @param  string|null  $paddingTop  Space above the text.
     * @param  string|null  $rel  Relationship of the linked page to the email.
     * @param  string  $target  Window the link opens in.
     * @param  string  $textDecoration  Lines drawn through, over or under the text.
     * @param  string  $textTransform  Capitalization of the text.
     */
    public function __construct(
        public readonly string $color = '#000000',
        public readonly ?string $cssClass = null,
        public readonly string $fontFamily = 'Ubuntu, Helvetica, Arial, sans-serif',
        public readonly string $fontSize = '13px',
        public readonly ?string $fontStyle = null,
        public readonly string $fontWeight = 'normal',
        public readonly ?string $href = null,
        public readonly ?string $letterSpacing = null,
        public readonly string $lineHeight = '22px',
        public readonly ?string $name = null,
        public readonly string $padding = '15px 10px',
        public readonly ?string $paddingBottom = null,
        public readonly ?string $paddingLeft = null,
        public readonly ?string $paddingRight = null,
        public readonly ?string $paddingTop = null,
        public readonly ?string $rel = null,
        public readonly string $target = '_blank',
        public readonly string $textDecoration = 'none',
        public readonly string $textTransform = 'uppercase',
    ) {
        //
    }

    /**
     * Get the view that represents the component.
     */
    #[Override]
    public function render(): View
    {
        $class = Collection::make(['mj-link', $this->cssClass])
            ->filter()
            ->implode(' ');

        return $this->view('mjml::navbar-link', [
            'class' => $class,
        ]);
    }

    /**
     * Address to link to, that of its navbar included.
     */
    public function link(): ?string
    {
        if ($this->href === null) {
            return null;
        }

        $base = $this->closest(Navbar::class)->baseUrl ?? '';

        return "{$base}{$this->href}";
    }
}
