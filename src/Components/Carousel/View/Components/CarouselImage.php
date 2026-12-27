<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Carousel\View\Components;

use Bjnstnkvc\Mjml\Helpers\Number;
use Bjnstnkvc\Mjml\View\BodyComponent;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Override;

class CarouselImage extends BodyComponent
{
    /**
     * Create a new component instance.
     *
     * @param  string  $alt  Text shown in place of the image.
     * @param  string|null  $borderRadius  Rounding of the corners of the image.
     * @param  string|null  $cssClass  CSS classes of the image and its thumbnail.
     * @param  string|null  $href  Address the image links to.
     * @param  string|null  $rel  Relationship of the linked page to the email.
     * @param  string|null  $src  Address of the image.
     * @param  string  $target  Window the link of the thumbnail opens in.
     * @param  string|null  $tbBorder  Border of the thumbnail.
     * @param  string|null  $tbBorderRadius  Rounding of the corners of the thumbnail.
     * @param  string|null  $tbWidth  Width of the thumbnail.
     * @param  string|null  $thumbnailsSrc  Address of the thumbnail.
     * @param  string|null  $title  Text shown on hover.
     */
    public function __construct(
        public readonly string $alt = '',
        public readonly ?string $borderRadius = null,
        public readonly ?string $cssClass = null,
        public readonly ?string $href = null,
        public readonly ?string $rel = null,
        public readonly ?string $src = null,
        public readonly string $target = '_blank',
        public readonly ?string $tbBorder = null,
        public readonly ?string $tbBorderRadius = null,
        public readonly ?string $tbWidth = null,
        public readonly ?string $thumbnailsSrc = null,
        public readonly ?string $title = null,
    ) {
        //
    }

    /**
     * Get the view that represents the component.
     */
    #[Override]
    public function render(): View
    {
        $position = $this->position();
        $width = $this->containerWidth();

        $class = Collection::make(['mj-carousel-image', "mj-carousel-image-{$position}", $this->cssClass])
            ->filter()
            ->implode(' ');

        return $this->view('mjml::carousel-image', [
            'class' => $class,
            'isFirst' => $position === 1,
            'fullWidth' => Number::write($width),
            'wholeWidth' => (int) $width,
        ]);
    }

    /**
     * Address of the image in the thumbnail.
     */
    public function thumbnail(): ?string
    {
        return filled($this->thumbnailsSrc) ? $this->thumbnailsSrc : $this->src;
    }

    /**
     * Width of the thumbnail in its HTML attribute.
     */
    public function thumbnailWidth(): ?int
    {
        return Number::parse($this->tbWidth);
    }

    /**
     * CSS classes of the thumbnail.
     */
    public function thumbnailClass(): string
    {
        return (string) Str::replaceMatches('~\S+~', '$0-thumbnail', (string) $this->cssClass);
    }

    /**
     * Position among the images of the carousel.
     */
    private function position(): int
    {
        $index = Collection::make($this->parent->children ?? [])
            ->whereInstanceOf(self::class)
            ->values()
            ->search($this, strict: true);

        return (int) $index + 1;
    }
}
