<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Image\Tests\Unit;

use Bjnstnkvc\Mjml\Components\Image\View\Components\Image;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use ReflectionParameter;

class ImageTest extends TestCase
{
    #[Test]
    public function it_has_the_defaults_of_mjml(): void
    {
        $this->assertSame(
            [
                'align' => 'center',
                'alt' => '',
                'border' => '0',
                'fontSize' => '13px',
                'height' => 'auto',
                'padding' => '10px 25px',
                'target' => '_blank',
            ],
            Arr::where($this->attributes(Image::resolve([])), fn (mixed $value): bool => is_string($value)),
        );
    }

    #[Test]
    #[DataProvider('values')]
    public function it_accepts_an_attribute(string $attribute, mixed $value, string $expected): void
    {
        $this->assertSame($expected, $this->attributes(Image::resolve([$attribute => $value]))[$attribute]);
    }

    #[Test]
    public function it_styles_fluid_images_below_the_breakpoint(): void
    {
        $style = Image::resolve([])->headStyle('320px');

        $this->assertStringStartsWith('@media only screen and (max-width:319px) {', $style);
        $this->assertStringContainsString('table.mj-full-width-mobile { width: 100% !important; }', $style);
        $this->assertStringContainsString('td.mj-full-width-mobile { width: auto !important; }', $style);
    }

    /**
     * @param  array<string, string>  $attributes
     */
    #[Test]
    #[DataProvider('widths')]
    public function it_fits_the_image_to_its_column(array $attributes, int $expected): void
    {
        $this->assertSame($expected, Image::resolve($attributes)->contentWidth());
    }

    #[Test]
    #[DataProvider('heights')]
    public function it_measures_the_height_for_outlook(string $height, ?string $expected): void
    {
        $this->assertSame($expected, Image::resolve(['height' => $height])->outlookHeight());
    }

    /**
     * Attributes with a value, and the one used.
     *
     * @return array<string, array{string, mixed, string}>
     */
    public static function values(): array
    {
        return [
            'alignment' => ['align', 'left', 'left'],
            'alternative text' => ['alt', 'John Doe', 'John Doe'],
            'border' => ['border', '1px solid #cccccc', '1px solid #cccccc'],
            'bottom border' => ['borderBottom', '1px solid #cccccc', '1px solid #cccccc'],
            'left border' => ['borderLeft', '1px solid #cccccc', '1px solid #cccccc'],
            'border radius' => ['borderRadius', '8px', '8px'],
            'right border' => ['borderRight', '1px solid #cccccc', '1px solid #cccccc'],
            'top border' => ['borderTop', '1px solid #cccccc', '1px solid #cccccc'],
            'container background color' => ['containerBackgroundColor', '#f4f4f4', '#f4f4f4'],
            'short container background color' => ['containerBackgroundColor', '#abc', '#aabbcc'],
            'CSS classes' => ['cssClass', 'photo wide', 'photo wide'],
            'fluid on phones' => ['fluidOnMobile', 'true', 'true'],
            'fluid on phones as a boolean' => ['fluidOnMobile', true, 'true'],
            'not fluid on phones as a boolean' => ['fluidOnMobile', false, 'false'],
            'font size' => ['fontSize', '16px', '16px'],
            'height' => ['height', '100px', '100px'],
            'link' => ['href', 'https://example.com?a=1&amp;b=2', 'https://example.com?a=1&b=2'],
            'largest height' => ['maxHeight', '200px', '200px'],
            'name of the link' => ['name', 'photo', 'photo'],
            'padding' => ['padding', '5px 10px', '5px 10px'],
            'bottom padding' => ['paddingBottom', '10px', '10px'],
            'left padding' => ['paddingLeft', '10px', '10px'],
            'right padding' => ['paddingRight', '10px', '10px'],
            'top padding' => ['paddingTop', '10px', '10px'],
            'relationship of the link' => ['rel', 'noopener', 'noopener'],
            'sizes' => ['sizes', '(max-width: 480px) 100vw, 300px', '(max-width: 480px) 100vw, 300px'],
            'source' => ['src', 'https://example.com/photo.jpg', 'https://example.com/photo.jpg'],
            'source set' => ['srcset', 'photo.jpg 1x, photo@2x.jpg 2x', 'photo.jpg 1x, photo@2x.jpg 2x'],
            'target of the link' => ['target', '_self', '_self'],
            'title' => ['title', 'John Doe', 'John Doe'],
            'image map' => ['usemap', '#map', '#map'],
            'width' => ['width', '200px', '200px'],
            'width as a number' => ['width', 200, '200'],
        ];
    }

    /**
     * Attributes of an image in 600 pixels, with its width.
     *
     * @return array<string, array{array<string, string>, int}>
     */
    public static function widths(): array
    {
        return [
            'no attributes' => [[], 550],
            'pixels' => [['width' => '200px'], 200],
            'pixels with decimals' => [['width' => '200.7px'], 200],
            'no unit' => [['width' => '200'], 200],
            'more pixels than there are' => [['width' => '800px'], 550],
            'zero' => [['width' => '0'], 0],
            'percent' => [['width' => '50%'], 50],
            'empty' => [['width' => ''], 550],
            'no number' => [['width' => 'auto'], 550],
            'padding' => [['padding' => '10px 50px'], 500],
            'padding by side' => [['paddingLeft' => '0', 'paddingRight' => '75px'], 525],
            'padding above and below' => [['paddingBottom' => '40px', 'paddingTop' => '40px'], 550],
            'border' => [['border' => '5px solid #000000'], 540],
            'border by side' => [['borderLeft' => '10px solid #000000'], 540],
            'border above and below' => [['borderBottom' => '5px solid #000000', 'borderTop' => '5px solid #000000'], 550],
            'width that fits next to the border' => [['border' => '5px solid #000000', 'width' => '200px'], 200],
        ];
    }

    /**
     * Heights, with the one classic Outlook gets.
     *
     * @return array<string, array{string, string|null}>
     */
    public static function heights(): array
    {
        return [
            'automatic' => ['auto', 'auto'],
            'pixels' => ['100px', '100'],
            'pixels with decimals' => ['100.5px', '100'],
            'no unit' => ['100', '100'],
            'zero' => ['0', '0'],
            'empty' => ['', null],
            'no number' => ['tall', null],
        ];
    }

    /**
     * Attributes of an image, by parameter.
     *
     * @return array<string, mixed>
     */
    private function attributes(Image $image): array
    {
        return Collection::make((new ReflectionMethod($image, '__construct'))->getParameters())
            ->mapWithKeys(fn (ReflectionParameter $parameter): array => [$parameter->name => $image->{$parameter->name}])
            ->all();
    }
}
