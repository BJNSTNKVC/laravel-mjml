<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Carousel\View\Components;

use Bjnstnkvc\Mjml\Components\Carousel\Enums\Icon;
use Bjnstnkvc\Mjml\Css\Syntax;
use Bjnstnkvc\Mjml\Helpers\Number;
use Bjnstnkvc\Mjml\View\BodyComponent;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Override;

class Carousel extends BodyComponent
{
    /**
     * Width of the thumbnails when none is set.
     */
    private const string THUMBNAIL_WIDTH = '110px';

    /**
     * Random name that sets the carousel apart from others.
     */
    private ?string $id = null;

    /**
     * Create a new component instance.
     *
     * @param  string  $align  Horizontal alignment of the cell around the carousel.
     * @param  string  $borderRadius  Rounding of the corners of the images.
     * @param  string|null  $containerBackgroundColor  Color behind the cell around the carousel.
     * @param  string|null  $cssClass  CSS classes of the cell around the carousel.
     * @param  string  $iconWidth  Width of the arrows.
     * @param  string|null  $leftIcon  Address of the arrow to the previous image.
     * @param  string|null  $padding  Space around the carousel.
     * @param  string|null  $paddingBottom  Space below the carousel.
     * @param  string|null  $paddingLeft  Space left of the carousel.
     * @param  string|null  $paddingRight  Space right of the carousel.
     * @param  string|null  $paddingTop  Space above the carousel.
     * @param  string|null  $rightIcon  Address of the arrow to the next image.
     * @param  string  $tbBorder  Border of the thumbnails.
     * @param  string  $tbBorderRadius  Rounding of the corners of the thumbnails.
     * @param  string  $tbHoverBorderColor  Color of the border of a thumbnail on hover.
     * @param  string  $tbSelectedBorderColor  Color of the border of the selected thumbnail.
     * @param  string|null  $tbWidth  Width of the thumbnails.
     * @param  string  $thumbnails  Which clients show the thumbnails.
     */
    public function __construct(
        public readonly string $align = 'center',
        public readonly string $borderRadius = '6px',
        public readonly ?string $containerBackgroundColor = null,
        public readonly ?string $cssClass = null,
        public readonly string $iconWidth = '44px',
        public readonly ?string $leftIcon = null,
        public readonly ?string $padding = null,
        public readonly ?string $paddingBottom = null,
        public readonly ?string $paddingLeft = null,
        public readonly ?string $paddingRight = null,
        public readonly ?string $paddingTop = null,
        public readonly ?string $rightIcon = null,
        public readonly string $tbBorder = '2px solid transparent',
        public readonly string $tbBorderRadius = '6px',
        public readonly string $tbHoverBorderColor = '#fead0d',
        public readonly string $tbSelectedBorderColor = '#cccccc',
        public readonly ?string $tbWidth = null,
        public readonly string $thumbnails = 'visible',
    ) {
        //
    }

    /**
     * Get the view that represents the component.
     */
    #[Override]
    public function render(): View
    {
        return $this->view('mjml::carousel', [
            'name' => "mj-carousel-{$this->id()}",
            'radio' => "mj-carousel-radio-{$this->id()}",
            'images' => $this->images(),
            'previousIcon' => $this->leftIcon ?? Icon::Previous->url(),
            'nextIcon' => $this->rightIcon ?? Icon::Next->url(),
            'iconImageWidth' => Number::parse($this->iconWidth),
            'hasThumbnails' => in_array($this->thumbnails, ['visible', 'supported'], true),
            'thumbnailDisplay' => $this->thumbnails === 'supported' ? 'none' : 'inline-block',
        ]);
    }

    /**
     * Styles only this component adds to the head.
     */
    #[Override]
    public function componentHeadStyle(string $breakpoint): string
    {
        $total = count($this->images());

        if ($total === 0) {
            return '';
        }

        $name = "mj-carousel-{$this->id()}";

        $whenSelected = fn (int $number, string $element): string => self::following(
            ".{$name}-radio-{$number}:checked", $total - $number, ".mj-carousel-content {$element}",
        );

        $whenHovered = fn (string $thumbnail, int $number, string $element): string => self::following(
            ".{$name}-{$thumbnail}:hover", $total - $number, ".mj-carousel-main {$element}",
        );

        $everyImage = $this->selectors(fn (int $number): string => self::following(
            ".{$name}-radio:checked", $number - 1, '.mj-carousel-content .mj-carousel-image',
        ));

        $selectedImage = $this->selectors(fn (int $number): string => $whenSelected($number, ".mj-carousel-image-{$number}"));
        $nextIcon = $this->selectors(fn (int $number): string => $whenSelected($number, '.mj-carousel-next-'.($number % $total + 1)));
        $previousIcon = $this->selectors(fn (int $number): string => $whenSelected($number, '.mj-carousel-previous-'.($number === 1 ? $total : $number - 1)));

        $selectedThumbnail = $this->selectors(fn (int $number): string => $whenSelected($number, ".{$name}-thumbnail-{$number}"));
        $everyThumbnail = $this->selectors(fn (int $number): string => $whenSelected($number, ".{$name}-thumbnail"));

        $otherImages = $this->selectors(fn (int $number): string => $whenHovered('thumbnail', $number, '.mj-carousel-image'));
        $hoveredImage = $this->selectors(fn (int $number): string => $whenHovered("thumbnail-{$number}", $number, ".mj-carousel-image-{$number}"));

        $iconWidth = self::declaration('width', $this->iconWidth);
        $selectedColor = self::declaration('border-color', $this->tbSelectedBorderColor);
        $hoverColor = self::declaration('border-color', $this->tbHoverBorderColor);

        return <<<CSS
            .mj-carousel { -webkit-user-select: none; -moz-user-select: none; user-select: none; }
            .{$name}-icons-cell { display: table-cell !important; {$iconWidth} }
            .mj-carousel-radio, .mj-carousel-next, .mj-carousel-previous { display: none !important; }
            .mj-carousel-thumbnail, .mj-carousel-next, .mj-carousel-previous { touch-action: manipulation; }
            {$everyImage} { display: none !important; }
            {$selectedImage} { display: block !important; }
            .mj-carousel-previous-icons, .mj-carousel-next-icons, {$nextIcon}, {$previousIcon} { display: block !important; }
            {$selectedThumbnail} { {$selectedColor} }
            {$everyThumbnail} { display: inline-block !important; }
            .mj-carousel-image img + div, .mj-carousel-thumbnail img + div { display: none !important; }
            {$otherImages} { display: none !important; }
            .mj-carousel-thumbnail:hover { {$hoverColor} }
            {$hoveredImage} { display: block !important; }
            .mj-carousel noinput { display: block !important; }
            .mj-carousel noinput .mj-carousel-image-1 { display: block !important; }
            .mj-carousel noinput .mj-carousel-arrows, .mj-carousel noinput .mj-carousel-thumbnails { display: none !important; }
            [owa] .mj-carousel-thumbnail { display: none !important; }
            @media screen yahoo {
                .{$name}-icons-cell, .mj-carousel-previous-icons, .mj-carousel-next-icons { display: none !important; }
                {$whenSelected(1, ".{$name}-thumbnail-1")} { border-color: transparent; }
            }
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
            'borderRadius' => $this->borderRadius,
            'tbBorder' => $this->tbBorder,
            'tbBorderRadius' => $this->tbBorderRadius,
            'tbWidth' => filled($this->tbWidth) ? $this->tbWidth : self::THUMBNAIL_WIDTH,
        ];
    }

    /**
     * Images the carousel shows.
     *
     * @return array<int, CarouselImage>
     */
    private function images(): array
    {
        return Collection::make($this->children)
            ->whereInstanceOf(CarouselImage::class)
            ->values()
            ->all();
    }

    /**
     * Random name of the carousel.
     */
    private function id(): string
    {
        return $this->id ??= bin2hex(random_bytes(8));
    }

    /**
     * Selectors with one for the number of each image.
     *
     * @param  Closure(int): string  $selector
     */
    private function selectors(Closure $selector): string
    {
        return Collection::range(1, count($this->images()))
            ->map($selector)
            ->implode(', ');
    }

    /**
     * Selector of an element that comes a number of others later.
     */
    private static function following(string $element, int $between, string $target): string
    {
        return "{$element} ".Str::repeat('+ * ', $between)."+ {$target}";
    }

    /**
     * Important CSS declaration that stays inside its rule.
     */
    private static function declaration(string $property, string $value): string
    {
        return Syntax::isSafe($value) ? "{$property}: {$value} !important;" : '';
    }
}
