<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Hero\Tests\Unit;

use Bjnstnkvc\Mjml\Components\Hero\View\Components\Hero;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use ReflectionParameter;

class HeroTest extends TestCase
{
    #[Test]
    public function it_has_the_defaults_of_mjml(): void
    {
        $this->assertSame(
            [
                'backgroundColor' => '#ffffff',
                'backgroundPosition' => 'center center',
                'height' => '0px',
                'mode' => 'fixed-height',
                'padding' => '0px',
                'verticalAlign' => 'top',
            ],
            Arr::where($this->attributes(Hero::resolve([])), fn (mixed $value): bool => is_string($value)),
        );
    }

    #[Test]
    #[DataProvider('values')]
    public function it_accepts_an_attribute(string $attribute, string $value, string $expected): void
    {
        $this->assertSame($expected, $this->attributes(Hero::resolve([$attribute => $value]))[$attribute]);
    }

    /**
     * @param  array<string, string>  $attributes
     */
    #[Test]
    #[DataProvider('widths')]
    public function it_leaves_its_width_without_the_padding(array $attributes, float $expected): void
    {
        $this->assertSame($expected, Hero::resolve($attributes)->innerWidth());
    }

    /**
     * @param  array<string, string>  $attributes
     */
    #[Test]
    #[DataProvider('heights')]
    public function it_leaves_its_height_without_the_padding(array $attributes, ?int $expected): void
    {
        $this->assertSame($expected, Hero::resolve($attributes)->boxHeight());
    }

    #[Test]
    #[DataProvider('ratios')]
    public function it_measures_the_ratio_of_its_image(?string $width, ?string $height, ?int $expected): void
    {
        $hero = Hero::resolve(['backgroundWidth' => $width, 'backgroundHeight' => $height]);

        $this->assertSame($expected, $hero->backgroundRatio());
    }

    /**
     * Attributes with a value, and the one used.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function values(): array
    {
        return [
            'alignment' => ['align', 'left', 'left'],
            'background color' => ['backgroundColor', '#f4f4f4', '#f4f4f4'],
            'short background color' => ['backgroundColor', '#abc', '#aabbcc'],
            'background height' => ['backgroundHeight', '400px', '400px'],
            'background position' => ['backgroundPosition', 'left bottom', 'left bottom'],
            'background URL' => ['backgroundUrl', 'https://example.com/image.png', 'https://example.com/image.png'],
            'background width' => ['backgroundWidth', '600px', '600px'],
            'border radius' => ['borderRadius', '4px', '4px'],
            'CSS classes' => ['cssClass', 'card wide', 'card wide'],
            'height' => ['height', '400px', '400px'],
            'inner background color' => ['innerBackgroundColor', '#f4f4f4', '#f4f4f4'],
            'short inner background color' => ['innerBackgroundColor', '#abc', '#aabbcc'],
            'inner padding' => ['innerPadding', '10px', '10px'],
            'bottom inner padding' => ['innerPaddingBottom', '10px', '10px'],
            'left inner padding' => ['innerPaddingLeft', '10px', '10px'],
            'right inner padding' => ['innerPaddingRight', '10px', '10px'],
            'top inner padding' => ['innerPaddingTop', '10px', '10px'],
            'mode' => ['mode', 'fluid-height', 'fluid-height'],
            'padding' => ['padding', '10px', '10px'],
            'bottom padding' => ['paddingBottom', '10px', '10px'],
            'left padding' => ['paddingLeft', '10px', '10px'],
            'right padding' => ['paddingRight', '10px', '10px'],
            'top padding' => ['paddingTop', '10px', '10px'],
            'vertical alignment' => ['verticalAlign', 'middle', 'middle'],
            'width' => ['width', '300px', '300px'],
        ];
    }

    /**
     * Attributes and the width left, in pixels.
     *
     * @return array<string, array{array<string, string>, float}>
     */
    public static function widths(): array
    {
        return [
            'none' => [[], 600.0],
            'padding' => [['padding' => '10px 20px'], 560.0],
            'padding on one side' => [['padding' => '10px 20px', 'paddingLeft' => '0'], 580.0],
            'inner padding' => [['innerPadding' => '10px 20px'], 600.0],
        ];
    }

    /**
     * Attributes and the height left, in pixels.
     *
     * @return array<string, array{array<string, string>, int|null}>
     */
    public static function heights(): array
    {
        return [
            'none' => [[], 0],
            'height' => [['height' => '400px'], 400],
            'height with decimals' => [['height' => '400.9px'], 400],
            'padding' => [['height' => '400px', 'padding' => '50px 20px'], 300],
            'padding on one side' => [['height' => '400px', 'padding' => '50px 20px', 'paddingTop' => '10px'], 340],
            'more padding than height' => [['height' => '20px', 'padding' => '30px'], -40],
            'not a number' => [['height' => 'auto'], null],
        ];
    }

    /**
     * Width and height of an image, and its ratio in percent.
     *
     * @return array<string, array{string|null, string|null, int|null}>
     */
    public static function ratios(): array
    {
        return [
            'none' => [null, null, null],
            'only a width' => ['600px', null, null],
            'only a height' => [null, '400px', null],
            'both' => ['600px', '300px', 50],
            'rounded down' => ['300px', '100px', 33],
            'rounded up' => ['200px', '101px', 51],
            'higher than wide' => ['300px', '600px', 200],
            'no width' => ['0px', '300px', null],
            'not a number' => ['auto', '300px', null],
        ];
    }

    /**
     * Attributes of a hero, by parameter.
     *
     * @return array<string, mixed>
     */
    private function attributes(Hero $hero): array
    {
        return Collection::make((new ReflectionMethod($hero, '__construct'))->getParameters())
            ->mapWithKeys(fn (ReflectionParameter $parameter): array => [$parameter->name => $hero->{$parameter->name}])
            ->all();
    }
}
