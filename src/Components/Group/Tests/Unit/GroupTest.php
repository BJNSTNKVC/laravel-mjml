<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Group\Tests\Unit;

use Bjnstnkvc\Mjml\Components\Group\View\Components\Group;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use ReflectionParameter;

class GroupTest extends TestCase
{
    #[Test]
    public function it_has_the_defaults_of_mjml(): void
    {
        $this->assertSame(
            ['direction' => 'ltr'],
            Arr::where($this->attributes(Group::resolve([])), fn (mixed $value): bool => is_string($value)),
        );
    }

    #[Test]
    #[DataProvider('values')]
    public function it_accepts_an_attribute(string $attribute, string $value, string $expected): void
    {
        $this->assertSame($expected, $this->attributes(Group::resolve([$attribute => $value]))[$attribute]);
    }

    /**
     * @param  array<string, string>  $attributes
     */
    #[Test]
    #[DataProvider('widths')]
    public function it_leaves_its_width_for_the_columns_inside(array $attributes, float $expected): void
    {
        $this->assertSame($expected, Group::resolve($attributes)->innerWidth());
    }

    /**
     * @param  array<string, string>  $attributes
     * @param  array<string, string|null>  $expected
     */
    #[Test]
    #[DataProvider('cells')]
    public function it_sizes_its_cell_in_classic_outlook(array $attributes, array $expected): void
    {
        $this->assertSame($expected, Group::resolve($attributes)->outlookStyles());
    }

    /**
     * @param  array<string, string>  $attributes
     */
    #[Test]
    #[DataProvider('queries')]
    public function it_sets_its_width_on_wide_screens(array $attributes, string $class, string $rule): void
    {
        $this->assertSame([$class => $rule], Group::resolve($attributes)->mediaQueries());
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
            'CSS classes' => ['cssClass', 'first wide', 'first wide'],
            'direction' => ['direction', 'rtl', 'rtl'],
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
            'empty width' => [['width' => ''], 600.0],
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
            'none' => [[], ['vertical-align' => null, 'width' => '600px']],
            'width in percent' => [['width' => '33.33%'], ['vertical-align' => null, 'width' => '199.98px']],
            'width in pixels' => [['width' => '150.5px'], ['vertical-align' => null, 'width' => '150px']],
            'vertical alignment' => [['verticalAlign' => 'bottom'], ['vertical-align' => 'bottom', 'width' => '600px']],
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
            'width in percent' => [['width' => '33.5%'], 'mj-column-per-33', '{ width:33.5% !important; max-width: 33.5%; }'],
            'width in pixels' => [['width' => '150.5px'], 'mj-column-px-150', '{ width:150px !important; max-width: 150px; }'],
            'width without a unit' => [['width' => '150'], 'mj-column-px-150', '{ width:150px !important; max-width: 150px; }'],
        ];
    }

    /**
     * Attributes of a group, by parameter.
     *
     * @return array<string, mixed>
     */
    private function attributes(Group $group): array
    {
        return Collection::make((new ReflectionMethod($group, '__construct'))->getParameters())
            ->mapWithKeys(fn (ReflectionParameter $parameter): array => [$parameter->name => $group->{$parameter->name}])
            ->all();
    }
}
