<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Section\View\Components;

use Bjnstnkvc\Mjml\Concerns\LeavesOutText;
use Bjnstnkvc\Mjml\View\Component;
use Illuminate\Contracts\View\View;
use Override;

class Section extends Component
{
    use LeavesOutText;

    /**
     * Create a new component instance.
     *
     * @param  string|null  $backgroundColor  Color behind the columns.
     * @param  string  $backgroundPosition  Position of the background image.
     * @param  string|null  $backgroundPositionX  Horizontal position of the background image.
     * @param  string|null  $backgroundPositionY  Vertical position of the background image.
     * @param  string  $backgroundRepeat  Whether the background image repeats.
     * @param  string  $backgroundSize  Size of the background image.
     * @param  string|null  $backgroundUrl  Address of the background image.
     * @param  string|null  $border  Border around the section.
     * @param  string|null  $borderBottom  Border below the section.
     * @param  string|null  $borderLeft  Border left of the section.
     * @param  string|null  $borderRadius  Roundness of the corners.
     * @param  string|null  $borderRight  Border right of the section.
     * @param  string|null  $borderTop  Border above the section.
     * @param  string|null  $cssClass  CSS classes of the outermost tag.
     * @param  string  $direction  Direction the columns are laid out in.
     * @param  string|null  $fullWidth  Whether the background spans the whole screen.
     * @param  string|null  $gutter  Space between the columns.
     * @param  string  $padding  Space around the columns.
     * @param  string|null  $paddingBottom  Space below the columns.
     * @param  string|null  $paddingLeft  Space left of the columns.
     * @param  string|null  $paddingRight  Space right of the columns.
     * @param  string|null  $paddingTop  Space above the columns.
     * @param  string  $textAlign  Alignment of the columns.
     */
    public function __construct(
        public readonly ?string $backgroundColor = null,
        public readonly string $backgroundPosition = 'top center',
        public readonly ?string $backgroundPositionX = null,
        public readonly ?string $backgroundPositionY = null,
        public readonly string $backgroundRepeat = 'repeat',
        public readonly string $backgroundSize = 'auto',
        public readonly ?string $backgroundUrl = null,
        public readonly ?string $border = null,
        public readonly ?string $borderBottom = null,
        public readonly ?string $borderLeft = null,
        public readonly ?string $borderRadius = null,
        public readonly ?string $borderRight = null,
        public readonly ?string $borderTop = null,
        public readonly ?string $cssClass = null,
        public readonly string $direction = 'ltr',
        public readonly ?string $fullWidth = null,
        public readonly ?string $gutter = null,
        public readonly string $padding = '20px 0',
        public readonly ?string $paddingBottom = null,
        public readonly ?string $paddingLeft = null,
        public readonly ?string $paddingRight = null,
        public readonly ?string $paddingTop = null,
        public readonly string $textAlign = 'center',
    ) {
        //
    }

    /**
     * Get the view that represents the component.
     */
    #[Override]
    public function render(): View
    {
        return $this->view('mjml::section', [
            'background' => $this->background(),
            'fill' => $this->fill(),
        ]);
    }

    /**
     * Width this component leaves for its children, in pixels.
     */
    #[Override]
    public function innerWidth(): float
    {
        return $this->boxWidth();
    }

    /**
     * Styles of the background.
     *
     * @return array<string, string|null>
     */
    private function background(): array
    {
        if (blank($this->backgroundUrl)) {
            return [
                'background' => $this->backgroundColor,
                'background-color' => $this->backgroundColor,
            ];
        }

        $position = implode(' ', $this->position());
        $image = "url('{$this->backgroundUrl}') {$position} / {$this->backgroundSize} {$this->backgroundRepeat}";

        return [
            'background' => ltrim("{$this->backgroundColor} {$image}"),
            'background-position' => $position,
            'background-repeat' => $this->backgroundRepeat,
            'background-size' => $this->backgroundSize,
        ];
    }

    /**
     * Attributes of the background image in classic Outlook.
     *
     * @return array{position: string, type: string, size: string|null, aspect: string|null}
     */
    private function fill(): array
    {
        $size = $this->backgroundSize;

        // Outlook only shows an image at its original size when it is tiled, so one
        // without a size repeats there no matter what. We will start it from the
        // top of the section then, since that is where MJML places it as well.
        if ($size === 'auto') {
            return [
                'position' => '0.5, 0',
                'type' => 'tile',
                'size' => null,
                'aspect' => null,
            ];
        }

        [$x, $y] = $this->position();

        $offset = $this->backgroundRepeat === 'repeat' ? 0 : 50;
        $left = self::percentage($x, ['left' => 0, 'center' => 50, 'right' => 100], 50);
        $top = self::percentage($y, ['top' => 0, 'center' => 50, 'bottom' => 100], 0);

        $position = sprintf('%s, %s', ($left - $offset) / 100, ($top - $offset) / 100);
        $type = $this->backgroundRepeat === 'no-repeat' ? 'frame' : 'tile';
        $scale = in_array($size, ['cover', 'contain'], true) ? '1,1' : str_replace(' ', ',', $size);
        $aspect = match (true) {
            $size === 'cover' => 'atleast',
            str_contains($size, ' ') => null,
            default => 'atmost',
        };

        return [
            'position' => $position,
            'type' => $type,
            'size' => $scale,
            'aspect' => $aspect,
        ];
    }

    /**
     * Position of the background image, the horizontal one first.
     *
     * @return array{string, string}
     */
    private function position(): array
    {
        $values = explode(' ', $this->backgroundPosition);
        $vertical = ['top', 'bottom'];

        [$x, $y] = match (count($values)) {
            1 => in_array($values[0], $vertical, true) ? ['center', $values[0]] : [$values[0], 'center'],
            2 => in_array($values[0], $vertical, true) || ($values[0] === 'center' && in_array($values[1], ['left', 'right'], true))
                ? [$values[1], $values[0]]
                : [$values[0], $values[1]],
            default => ['center', 'top'],
        };

        return [
            filled($this->backgroundPositionX) ? $this->backgroundPositionX : $x,
            filled($this->backgroundPositionY) ? $this->backgroundPositionY : $y,
        ];
    }

    /**
     * Read a position as a whole percentage.
     *
     * @param  array<string, int>  $names
     */
    private static function percentage(string $position, array $names, int $default): int
    {
        return $names[$position] ?? (preg_match('~^\d+(\.\d+)?%$~D', $position) === 1 ? (int) $position : $default);
    }
}
