<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Column\View\Components;

use Bjnstnkvc\Mjml\Components\Group\View\Components\Group;
use Bjnstnkvc\Mjml\Components\Section\View\Components\Section;
use Bjnstnkvc\Mjml\Concerns\LeavesOutText;
use Bjnstnkvc\Mjml\Enums\Direction;
use Bjnstnkvc\Mjml\Enums\Side;
use Bjnstnkvc\Mjml\Enums\Unit;
use Bjnstnkvc\Mjml\Values\Gutter;
use Bjnstnkvc\Mjml\Values\Size;
use Bjnstnkvc\Mjml\View\BodyComponent;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Override;

class Column extends BodyComponent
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
        $gutter = $this->gutter();
        $gutterClass = $gutter?->class($this->size()->unit);

        $class = Collection::make([$this->widthClass(), $gutterClass, 'mj-outlook-group-fix', $this->cssClass])
            ->filter()
            ->implode(' ');

        $padding = $this->isGrouped() ? $gutter?->padding($this->size()->unit) : $gutter?->stacked();

        return $this->view('mjml::column', [
            'class' => $class,
            'phoneWidth' => $this->phoneWidth(),
            'phonePadding' => $padding?->toString(),
        ]);
    }

    /**
     * Width this component leaves for its children, in pixels.
     */
    #[Override]
    public function innerWidth(): float
    {
        $containerWidth = $this->containerWidth();
        $share = (int) ($containerWidth / $this->siblings());
        $size = $this->writtenSize() ?? Size::pixels($share);
        $width = $size->toPixels($containerWidth)->value;

        $innerBorders = $this->borderSize(Side::Left, 'inner-border') + $this->borderSize(Side::Right, 'inner-border');

        return $width - $this->spacing() - $innerBorders;
    }

    /**
     * Styles for the Outlook cell around this component.
     *
     * @return array<string, string|null>
     */
    #[Override]
    public function outlookStyles(): array
    {
        $width = $this->size()->toPixels($this->containerWidth());
        $padding = $this->gutter()?->padding(Unit::Pixel);

        return [
            'vertical-align' => $this->verticalAlign,
            'width' => $width->rounded()->toString(),
            'padding' => $padding?->toString(),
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
        $size = $this->desktopSize();
        $width = $size->rounded()->toString();
        $queries = [$this->widthClass() => "{ width:{$width} !important; max-width: {$width}; }"];

        $gutter = $this->gutter();

        if ($gutter instanceof Gutter && $this->stacksOnPhones()) {
            $padding = $gutter->padding($size->unit)->toString();

            $queries[$gutter->class($size->unit)] = "{ padding: {$padding} !important; }";
        }

        return [...$queries, ...parent::mediaQueries()];
    }

    /**
     * Width of the column, as written or shared.
     */
    private function size(): Size
    {
        $share = 100 / $this->siblings();

        return $this->writtenSize() ?? Size::percent($share);
    }

    /**
     * Width written on the column.
     */
    private function writtenSize(): ?Size
    {
        if (blank($this->width)) {
            return null;
        }

        return Size::parse($this->width, decimals: true);
    }

    /**
     * Width on wide screens, less its share of the gutters.
     */
    private function desktopSize(): Size
    {
        $size = $this->size();

        return $this->gutter()?->narrow($size) ?? $size;
    }

    /**
     * Width on screens too narrow for columns side by side.
     */
    private function phoneWidth(): string
    {
        if ($this->stacksOnPhones()) {
            return '100%';
        }

        $hasGutter = $this->gutter() instanceof Gutter;
        $size = $hasGutter ? $this->desktopSize() : $this->writtenSize();

        if (! $size instanceof Size) {
            $share = (int) (100 / $this->siblings());

            return Size::percent($share)->toString();
        }

        if ($size->unit->isPercent()) {
            return $size->toString();
        }

        $containerWidth = (int) $this->containerWidth();

        return $size->toPercent($containerWidth)->normalized()->toString();
    }

    /**
     * Class that sets the width on wide screens.
     */
    private function widthClass(): string
    {
        $width = $this->desktopSize()->rounded();

        return "mj-column-{$width->token()}";
    }

    /**
     * Space the section leaves between its columns.
     */
    private function gutter(): ?Gutter
    {
        $section = $this->isGrouped() ? $this->closest(Section::class) : $this->parent;

        if (! $section instanceof Section || blank($section->gutter)) {
            return null;
        }

        $row = $this->parent instanceof Group ? $this->parent : $section;

        $size = Size::parse($section->gutter, decimals: true);
        $direction = Direction::tryFrom($row->direction) ?? Direction::LeftToRight;

        return new Gutter($size, $this->containerWidth(), $direction, $this->index, $this->total);
    }

    /**
     * Whether the column stays next to its neighbours on phones.
     */
    private function isGrouped(): bool
    {
        return $this->parent instanceof Group;
    }

    /**
     * Whether the column goes below its neighbours on phones.
     */
    private function stacksOnPhones(): bool
    {
        return ! $this->isGrouped();
    }
}
