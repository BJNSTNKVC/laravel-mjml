<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Wrapper\Tests\Unit;

use Bjnstnkvc\Mjml\Components\Wrapper\View\Components\Wrapper;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use ReflectionParameter;

class WrapperTest extends TestCase
{
    #[Test]
    public function it_has_the_defaults_of_mjml(): void
    {
        $this->assertSame(
            [
                'backgroundPosition' => 'top center',
                'backgroundRepeat' => 'repeat',
                'backgroundSize' => 'auto',
                'direction' => 'ltr',
                'padding' => '20px 0',
                'textAlign' => 'center',
            ],
            Arr::where($this->attributes(Wrapper::resolve([])), fn (mixed $value): bool => is_string($value)),
        );
    }

    #[Test]
    #[DataProvider('values')]
    public function it_accepts_an_attribute(string $attribute, string $value, string $expected): void
    {
        $this->assertSame($expected, $this->attributes(Wrapper::resolve([$attribute => $value]))[$attribute]);
    }

    /**
     * @param  array<string, string>  $attributes
     */
    #[Test]
    #[DataProvider('widths')]
    public function it_leaves_its_width_for_the_sections_inside(array $attributes, float $expected): void
    {
        $this->assertSame($expected, Wrapper::resolve($attributes)->innerWidth());
    }

    #[Test]
    public function it_does_not_know_attributes_without_an_effect(): void
    {
        $wrapper = Wrapper::resolve([])->withAttributes(['gutter' => '10px', 'text-padding' => '10px']);

        $this->assertSame(['gutter', 'text-padding'], $wrapper->unknownAttributes());
    }

    /**
     * Attributes with a value, and the one used.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function values(): array
    {
        return [
            'background color' => ['backgroundColor', '#f4f4f4', '#f4f4f4'],
            'short background color' => ['backgroundColor', '#abc', '#aabbcc'],
            'background position' => ['backgroundPosition', 'left bottom', 'left bottom'],
            'horizontal background position' => ['backgroundPositionX', '25%', '25%'],
            'vertical background position' => ['backgroundPositionY', '75%', '75%'],
            'background repeat' => ['backgroundRepeat', 'no-repeat', 'no-repeat'],
            'background size' => ['backgroundSize', 'cover', 'cover'],
            'background URL' => ['backgroundUrl', 'https://example.com/image.png', 'https://example.com/image.png'],
            'border' => ['border', '1px solid #000000', '1px solid #000000'],
            'bottom border' => ['borderBottom', '1px solid #000000', '1px solid #000000'],
            'left border' => ['borderLeft', '1px solid #000000', '1px solid #000000'],
            'border radius' => ['borderRadius', '4px', '4px'],
            'right border' => ['borderRight', '1px solid #000000', '1px solid #000000'],
            'top border' => ['borderTop', '1px solid #000000', '1px solid #000000'],
            'CSS classes' => ['cssClass', 'card wide', 'card wide'],
            'direction' => ['direction', 'rtl', 'rtl'],
            'full width' => ['fullWidth', 'full-width', 'full-width'],
            'gap' => ['gap', '10px', '10px'],
            'padding' => ['padding', '10px', '10px'],
            'bottom padding' => ['paddingBottom', '10px', '10px'],
            'left padding' => ['paddingLeft', '10px', '10px'],
            'right padding' => ['paddingRight', '10px', '10px'],
            'top padding' => ['paddingTop', '10px', '10px'],
            'text alignment' => ['textAlign', 'left', 'left'],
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
            'padding' => [['padding' => '10px 20px'], 560.0],
            'border' => [['border' => '5px solid #000000'], 590.0],
            'both' => [['paddingLeft' => '20px', 'borderRight' => '5px solid #000000'], 575.0],
            'a rounded corner' => [['borderRadius' => '10px'], 600.0],
        ];
    }

    /**
     * Attributes of a wrapper, by parameter.
     *
     * @return array<string, mixed>
     */
    private function attributes(Wrapper $wrapper): array
    {
        return Collection::make((new ReflectionMethod($wrapper, '__construct'))->getParameters())
            ->mapWithKeys(fn (ReflectionParameter $parameter): array => [$parameter->name => $wrapper->{$parameter->name}])
            ->all();
    }
}
