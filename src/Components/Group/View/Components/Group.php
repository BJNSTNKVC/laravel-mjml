<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Group\View\Components;

use Bjnstnkvc\Mjml\Concerns\LeavesOutText;
use Bjnstnkvc\Mjml\Values\Size;
use Bjnstnkvc\Mjml\View\BodyComponent;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Override;

class Group extends BodyComponent
{
    use LeavesOutText;

    /**
     * Create a new component instance.
     *
     * @param  string|null  $align  Alignment of the group in classic Outlook.
     * @param  string|null  $backgroundColor  Color behind the columns.
     * @param  string|null  $cssClass  CSS classes of the outermost tag.
     * @param  string  $direction  Direction the columns are laid out in.
     * @param  string|null  $verticalAlign  Vertical alignment of the group.
     * @param  string|null  $width  Width of the group, in pixels or percent.
     */
    public function __construct(
        public readonly ?string $align = null,
        public readonly ?string $backgroundColor = null,
        public readonly ?string $cssClass = null,
        public readonly string $direction = 'ltr',
        public readonly ?string $verticalAlign = null,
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
        $class = Collection::make([$this->widthClass(), 'mj-outlook-group-fix', $this->cssClass])
            ->filter()
            ->implode(' ');

        return $this->view('mjml::group', [
            'class' => $class,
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

        return $size->toPixels($containerWidth)->value;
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

        return [
            'vertical-align' => $this->verticalAlign,
            'width' => $width->toString(),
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
        $width = $this->size()->toString();
        $queries = [$this->widthClass() => "{ width:{$width} !important; max-width: {$width}; }"];

        return [...$queries, ...parent::mediaQueries()];
    }

    /**
     * Width of the group, as written or shared.
     */
    private function size(): Size
    {
        $share = 100 / $this->siblings();

        return $this->writtenSize() ?? Size::percent($share);
    }

    /**
     * Width written on the group.
     */
    private function writtenSize(): ?Size
    {
        if (blank($this->width)) {
            return null;
        }

        return Size::parse($this->width, decimals: true);
    }

    /**
     * Class that sets the width on wide screens.
     */
    private function widthClass(): string
    {
        $size = $this->size();
        $whole = $size->with((int) $size->value);

        return "mj-column-{$whole->token()}";
    }
}
