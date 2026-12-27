<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Column\Tests\Unit;

use Bjnstnkvc\Mjml\Components\Column\View\Components\Column;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use ReflectionParameter;

class ColumnTest extends TestCase
{
    #[Test]
    public function it_has_the_defaults_of_mjml(): void
    {
        $this->assertSame(
            ['direction' => 'ltr', 'verticalAlign' => 'top'],
            Arr::where($this->attributes(Column::resolve([])), fn (mixed $value): bool => is_string($value)),
        );
    }

    #[Test]
    #[DataProvider('values')]
    public function it_accepts_an_attribute(string $attribute, string $value, string $expected): void
    {
        $this->assertSame($expected, $this->attributes(Column::resolve([$attribute => $value]))[$attribute]);
    }

    /**
     * @param  array<string, string>  $attributes
     */
    #[Test]
    #[DataProvider('widths')]
    public function it_leaves_its_width_for_the_components_inside(array $attributes, float $expected): void
    {
        $this->assertSame($expected, Column::resolve($attributes)->innerWidth());
    }

    /**
     * @param  array<string, string>  $attributes
     * @param  array<string, string|null>  $expected
     */
    #[Test]
    #[DataProvider('cells')]
    public function it_sizes_its_cell_in_classic_outlook(array $attributes, array $expected): void
    {
        $this->assertSame($expected, Column::resolve($attributes)->outlookStyles());
    }

    /**
     * @param  array<string, string>  $attributes
     */
    #[Test]
    #[DataProvider('queries')]
    public function it_sets_its_width_on_wide_screens(array $attributes, string $class, string $rule): void
    {
        $this->assertSame([$class => $rule], Column::resolve($attributes)->mediaQueries());
    }

    /**
     * Attributes with a value, and the one used.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function values(): array
    {
        return [
            'alignment' => ['align', 'center', 'center'],
            'background color' => ['backgroundColor', '#f4f4f4', '#f4f4f4'],
            'short background color' => ['backgroundColor', '#abc', '#aabbcc'],
            'border' => ['border', '1px solid #000000', '1px solid #000000'],
            'bottom border' => ['borderBottom', '1px solid #000000', '1px solid #000000'],
            'left border' => ['borderLeft', '1px solid #000000', '1px solid #000000'],
            'border radius' => ['borderRadius', '4px', '4px'],
            'right border' => ['borderRight', '1px solid #000000', '1px solid #000000'],
            'top border' => ['borderTop', '1px solid #000000', '1px solid #000000'],
            'CSS classes' => ['cssClass', 'first wide', 'first wide'],
            'direction' => ['direction', 'rtl', 'rtl'],
            'inner background color' => ['innerBackgroundColor', '#abc', '#aabbcc'],
            'inner border' => ['innerBorder', '1px solid #000000', '1px solid #000000'],
            'inner bottom border' => ['innerBorderBottom', '1px solid #000000', '1px solid #000000'],
            'inner left border' => ['innerBorderLeft', '1px solid #000000', '1px solid #000000'],
            'inner border radius' => ['innerBorderRadius', '4px', '4px'],
            'inner right border' => ['innerBorderRight', '1px solid #000000', '1px solid #000000'],
            'inner top border' => ['innerBorderTop', '1px solid #000000', '1px solid #000000'],
            'padding' => ['padding', '10px', '10px'],
            'bottom padding' => ['paddingBottom', '10px', '10px'],
            'left padding' => ['paddingLeft', '10px', '10px'],
            'right padding' => ['paddingRight', '10px', '10px'],
            'top padding' => ['paddingTop', '10px', '10px'],
            'vertical alignment' => ['verticalAlign', 'middle', 'middle'],
            'width' => ['width', '50%', '50%'],
        ];
    }

    /**
     * Attributes and the space left, in pixels.
     *
     * @return array<string, array{array<string, string>, float}>
     */
    public static function widths(): array
    {
        return [
            'none' => [[], 600.0],
            'width in percent' => [['width' => '33.5%'], 201.0],
            'width in pixels' => [['width' => '150.5px'], 150.0],
            'padding' => [['width' => '300px', 'padding' => '10px 20px', 'paddingRight' => '5px'], 275.0],
            'border' => [['width' => '300px', 'border' => '5px solid #000000', 'borderLeft' => '1px solid #000000'], 294.0],
            'inner border' => [['width' => '300px', 'innerBorder' => '2px solid #000000', 'innerBorderRight' => '0'], 298.0],
        ];
    }

    /**
     * Attributes and the styles of the Outlook cell.
     *
     * @return array<string, array{array<string, string>, array<string, string|null>}>
     */
    public static function cells(): array
    {
        return [
            'none' => [[], ['vertical-align' => 'top', 'width' => '600px', 'padding' => null]],
            'width in percent' => [['width' => '33.5%'], ['vertical-align' => 'top', 'width' => '201px', 'padding' => null]],
            'width in pixels' => [['width' => '150.5px'], ['vertical-align' => 'top', 'width' => '150px', 'padding' => null]],
            'vertical alignment' => [['verticalAlign' => 'bottom'], ['vertical-align' => 'bottom', 'width' => '600px', 'padding' => null]],
        ];
    }

    /**
     * Attributes, and the class and rule of the media query.
     *
     * @return array<string, array{array<string, string>, string, string}>
     */
    public static function queries(): array
    {
        return [
            'none' => [[], 'mj-column-per-100', '{ width:100% !important; max-width: 100%; }'],
            'width in percent' => [['width' => '33.5%'], 'mj-column-per-33-5', '{ width:33.5% !important; max-width: 33.5%; }'],
            'width in pixels' => [['width' => '150.5px'], 'mj-column-px-150', '{ width:150px !important; max-width: 150px; }'],
            'width without a unit' => [['width' => '150'], 'mj-column-px-150', '{ width:150px !important; max-width: 150px; }'],
        ];
    }

    /**
     * Attributes of a column, by parameter.
     *
     * @return array<string, mixed>
     */
    private function attributes(Column $column): array
    {
        return Collection::make((new ReflectionMethod($column, '__construct'))->getParameters())
            ->mapWithKeys(fn (ReflectionParameter $parameter): array => [$parameter->name => $column->{$parameter->name}])
            ->all();
    }
}
