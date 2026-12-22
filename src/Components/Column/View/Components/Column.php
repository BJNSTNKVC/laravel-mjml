<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Column\View\Components;

use Bjnstnkvc\Mjml\Components\Section\View\Components\Section;
use Bjnstnkvc\Mjml\Concerns\LeavesOutText;
use Bjnstnkvc\Mjml\Helpers\Size;
use Bjnstnkvc\Mjml\View\Component;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Override;

class Column extends Component
{
    use LeavesOutText;

    /**
     * Create a new component instance.
     *
     * @param  string|null  $align  Alignment of the column in classic Outlook.
     * @param  string|null  $backgroundColor  Color behind the contents.
     * @param  string|null  $border  Border around the column.
     * @param  string|null  $borderBottom  Border below the column.
     * @param  string|null  $borderLeft  Border left of the column.
     * @param  string|null  $borderRadius  Roundness of the corners.
     * @param  string|null  $borderRight  Border right of the column.
     * @param  string|null  $borderTop  Border above the column.
     * @param  string|null  $cssClass  CSS classes of the outermost tag.
     * @param  string  $direction  Direction the contents are laid out in.
     * @param  string|null  $innerBackgroundColor  Color behind the contents, inside the padding.
     * @param  string|null  $innerBorder  Border around the contents, inside the padding.
     * @param  string|null  $innerBorderBottom  Border below the contents, inside the padding.
     * @param  string|null  $innerBorderLeft  Border left of the contents, inside the padding.
     * @param  string|null  $innerBorderRadius  Roundness of the corners inside the padding.
     * @param  string|null  $innerBorderRight  Border right of the contents, inside the padding.
     * @param  string|null  $innerBorderTop  Border above the contents, inside the padding.
     * @param  string|null  $padding  Space around the contents.
     * @param  string|null  $paddingBottom  Space below the contents.
     * @param  string|null  $paddingLeft  Space left of the contents.
     * @param  string|null  $paddingRight  Space right of the contents.
     * @param  string|null  $paddingTop  Space above the contents.
     * @param  string  $verticalAlign  Vertical alignment of the column.
     * @param  string|null  $width  Width of the column, in pixels or percent.
     */
    public function __construct(
        public readonly ?string $align = null,
        public readonly ?string $backgroundColor = null,
        public readonly ?string $border = null,
        public readonly ?string $borderBottom = null,
        public readonly ?string $borderLeft = null,
        public readonly ?string $borderRadius = null,
        public readonly ?string $borderRight = null,
        public readonly ?string $borderTop = null,
        public readonly ?string $cssClass = null,
        public readonly string $direction = 'ltr',
        public readonly ?string $innerBackgroundColor = null,
        public readonly ?string $innerBorder = null,
        public readonly ?string $innerBorderBottom = null,
        public readonly ?string $innerBorderLeft = null,
        public readonly ?string $innerBorderRadius = null,
        public readonly ?string $innerBorderRight = null,
        public readonly ?string $innerBorderTop = null,
        public readonly ?string $padding = null,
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
        $hasGutter = filled($this->gutter());
        $gutterClass = $hasGutter ? $this->gutterClass() : null;
        $stacked = $hasGutter ? $this->phonePadding() : null;

        $class = Collection::make([$this->widthClass(), $gutterClass, 'mj-outlook-group-fix', $this->cssClass])
            ->filter()
            ->implode(' ');

        return $this->view('mjml::column', [
            'class' => $class,
            'stacked' => $stacked,
        ]);
    }

    /**
     * Width this component leaves for its children, in pixels.
     */
    #[Override]
    public function innerWidth(): float
    {
        $size = filled($this->width)
            ? Size::parse($this->width, decimals: true)
            : new Size((int) ($this->containerWidth() / $this->siblings()), 'px');

        $width = $size->unit === '%' ? $this->containerWidth() * $size->value / 100 : $size->value;

        return $width
            - $this->spacing()
            - $this->borderSize('left', 'inner-border')
            - $this->borderSize('right', 'inner-border');
    }

    /**
     * Styles for the Outlook cell around this component.
     *
     * @return array<string, string|null>
     */
    #[Override]
    public function outlookStyles(): array
    {
        $size = $this->size();
        $width = $size->unit === '%' ? $this->containerWidth() * $size->value / 100 : $size->value;
        $padding = filled($this->gutter()) ? self::padding($this->gutterPadding('px'), 'px') : null;

        return [
            'vertical-align' => $this->verticalAlign,
            'width' => self::pixels($width).'px',
            'padding' => $padding,
        ];
    }

    /**
     * Media queries of this component and its children, by class.
     *
     * @return array<string, string>
     */
    #[Override]
    public function mediaQueries(): array
    {
        $gutter = filled($this->gutter());
        $size = $gutter ? $this->desktopSize() : $this->size();
        $width = self::number($size->unit === 'px' ? self::pixels($size->value) : $size->value).$size->unit;

        $queries = [$this->widthClass() => "{ width:{$width} !important; max-width: {$width}; }"];

        if ($gutter) {
            $padding = self::padding($this->gutterPadding($size->unit), $size->unit);

            $queries[$this->gutterClass()] = "{ padding: {$padding} !important; }";
        }

        return [...$queries, ...parent::mediaQueries()];
    }

    /**
     * Width of the column on wide screens, as written or shared.
     */
    private function size(): Size
    {
        return filled($this->width)
            ? Size::parse($this->width, decimals: true)
            : new Size(100 / $this->siblings(), '%');
    }

    /**
     * Width on wide screens, less its share of the gutters.
     */
    private function desktopSize(): Size
    {
        $size = $this->size();
        $reduction = $this->gutterIn($size->unit) * ($this->total - 1) / $this->total;
        $width = max(0, self::fixed($size->value - $reduction));

        if ($size->unit !== 'px') {
            return new Size($width, $size->unit);
        }

        // Columns can only be whole pixels wide, so the pixels the gutters leave over
        // are handed out one by one. We will give them to the first columns, so the
        // widths and the gutters still add up to the width that was asked for.
        $whole = floor($width);
        $extra = max(0, min($this->total, self::pixels($this->total * ($width - $whole))));

        return new Size($whole + ($this->index < $extra ? 1 : 0), 'px');
    }

    /**
     * Class that sets the width on wide screens.
     */
    private function widthClass(): string
    {
        $size = filled($this->gutter()) ? $this->desktopSize() : $this->size();
        $width = str_replace('.', '-', self::number($size->unit === 'px' ? self::pixels($size->value) : $size->value));

        return $size->unit === '%' ? "mj-column-per-{$width}" : "mj-column-px-{$width}";
    }

    /**
     * Class that sets the gutter padding on wide screens.
     */
    private function gutterClass(): string
    {
        $unit = $this->size()->unit;
        $gutter = $this->gutterIn($unit);
        $value = str_replace('.', '-', self::number(self::fixed($unit === 'px' ? self::pixels($gutter) : $gutter)));
        $name = $unit === '%' ? 'per' : $unit;
        $direction = $this->sectionDirection() === 'rtl' ? '-rtl' : '';

        return 'mj-column-gutter-'.$this->total.'-'.($this->index + 1)."-{$name}-{$value}{$direction}";
    }

    /**
     * Padding that makes up the gutters on wide screens.
     *
     * @return array{float, float, float, float}
     */
    private function gutterPadding(string $unit): array
    {
        if ($this->total === 1) {
            return [0, 0, 0, 0];
        }

        $gutter = $this->gutterIn($unit);
        $first = $this->index === 0;
        $last = $this->index + 1 === $this->total;

        [$leading, $trailing] = $unit === 'px'
            ? [ceil(self::pixels($gutter) / 2), floor(self::pixels($gutter) / 2)]
            : [$gutter / 2, $gutter / 2];

        return $this->sectionDirection() === 'rtl'
            ? [0, $first ? 0 : $trailing, 0, $last ? 0 : $leading]
            : [0, $last ? 0 : $leading, 0, $first ? 0 : $trailing];
    }

    /**
     * Padding that spaces the columns once they are stacked.
     */
    private function phonePadding(): string
    {
        $half = $this->gutterIn('%') / 2;

        return self::padding([$this->index === 0 ? 0 : $half, 0, $this->index + 1 === $this->total ? 0 : $half, 0], '%');
    }

    /**
     * Gutter of the section, converted to a unit.
     */
    private function gutterIn(string $unit): float
    {
        $size = Size::parse((string) $this->gutter(), decimals: true);

        return match (true) {
            $size->unit === $unit => $size->value,
            $size->unit === 'px' && $unit === '%' => $size->value / $this->containerWidth() * 100,
            $size->unit === '%' && $unit === 'px' => $this->containerWidth() * $size->value / 100,
            default => $size->value,
        };
    }

    /**
     * Space the section leaves between its columns.
     */
    private function gutter(): ?string
    {
        return $this->parent instanceof Section ? $this->parent->gutter : null;
    }

    /**
     * Direction the section lays its columns out in.
     */
    private function sectionDirection(): ?string
    {
        return $this->parent instanceof Section ? $this->parent->direction : null;
    }

    /**
     * Write the four sides of a padding.
     *
     * @param  array{float, float, float, float}  $sides
     */
    private static function padding(array $sides, string $unit): string
    {
        return Collection::make($sides)
            ->map(fn (float $side): string => ($unit === 'px' ? self::pixels($side) : self::number(self::fixed($side))).$unit)
            ->implode(' ');
    }

    /**
     * Round a number to whole pixels, halves upwards.
     */
    private static function pixels(float $value): int
    {
        return (int) floor($value + 0.5);
    }

    /**
     * Round a number to six decimals.
     */
    private static function fixed(float $value): float
    {
        return (float) sprintf('%.6F', $value);
    }

    /**
     * Write a number as briefly as it can be read back.
     */
    private static function number(float $value): string
    {
        return (string) preg_replace('~\.0$~', '', (string) json_encode($value));
    }
}
