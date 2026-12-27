<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Button\Tests\Unit;

use Bjnstnkvc\Mjml\Components\Button\View\Components\Button;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use ReflectionParameter;

class ButtonTest extends TestCase
{
    #[Test]
    public function it_has_the_defaults_of_mjml(): void
    {
        $this->assertSame(
            [
                'align' => 'center',
                'backgroundColor' => '#414141',
                'border' => 'none',
                'borderRadius' => '3px',
                'color' => '#ffffff',
                'fontFamily' => 'Ubuntu, Helvetica, Arial, sans-serif',
                'fontSize' => '13px',
                'fontWeight' => 'normal',
                'innerPadding' => '10px 25px',
                'lineHeight' => '120%',
                'padding' => '10px 25px',
                'target' => '_blank',
                'textDecoration' => 'none',
                'textTransform' => 'none',
                'verticalAlign' => 'middle',
            ],
            Arr::where($this->attributes(Button::resolve([])), fn (mixed $value): bool => is_string($value)),
        );
    }

    #[Test]
    #[DataProvider('values')]
    public function it_accepts_an_attribute(string $attribute, mixed $value, string $expected): void
    {
        $this->assertSame($expected, $this->attributes(Button::resolve([$attribute => $value]))[$attribute]);
    }

    /**
     * @param  array<string, string>  $attributes
     */
    #[Test]
    #[DataProvider('widths')]
    public function it_leaves_room_for_the_padding_and_border(array $attributes, ?string $expected): void
    {
        $this->assertSame($expected, Button::resolve($attributes)->contentWidth());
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
            'background color' => ['backgroundColor', '#1d3557', '#1d3557'],
            'short background color' => ['backgroundColor', '#abc', '#aabbcc'],
            'no background color' => ['backgroundColor', 'none', 'none'],
            'border' => ['border', '1px solid #cccccc', '1px solid #cccccc'],
            'bottom border' => ['borderBottom', '1px solid #cccccc', '1px solid #cccccc'],
            'left border' => ['borderLeft', '1px solid #cccccc', '1px solid #cccccc'],
            'border radius' => ['borderRadius', '8px', '8px'],
            'right border' => ['borderRight', '1px solid #cccccc', '1px solid #cccccc'],
            'top border' => ['borderTop', '1px solid #cccccc', '1px solid #cccccc'],
            'color' => ['color', '#1d3557', '#1d3557'],
            'short color' => ['color', '#abc', '#aabbcc'],
            'container background color' => ['containerBackgroundColor', '#f4f4f4', '#f4f4f4'],
            'short container background color' => ['containerBackgroundColor', '#abc', '#aabbcc'],
            'CSS classes' => ['cssClass', 'action wide', 'action wide'],
            'font family' => ['fontFamily', 'Arial, sans-serif', 'Arial, sans-serif'],
            'font size' => ['fontSize', '16px', '16px'],
            'font style' => ['fontStyle', 'italic', 'italic'],
            'font weight' => ['fontWeight', '700', '700'],
            'font weight as a number' => ['fontWeight', 700, '700'],
            'height' => ['height', '50px', '50px'],
            'link' => ['href', 'https://example.com?a=1&amp;b=2', 'https://example.com?a=1&b=2'],
            'inner padding' => ['innerPadding', '5px 10px', '5px 10px'],
            'letter spacing' => ['letterSpacing', '2px', '2px'],
            'line height' => ['lineHeight', '20px', '20px'],
            'name of the link' => ['name', 'action', 'action'],
            'padding' => ['padding', '5px 10px', '5px 10px'],
            'bottom padding' => ['paddingBottom', '10px', '10px'],
            'left padding' => ['paddingLeft', '10px', '10px'],
            'right padding' => ['paddingRight', '10px', '10px'],
            'top padding' => ['paddingTop', '10px', '10px'],
            'relationship of the link' => ['rel', 'noopener', 'noopener'],
            'target of the link' => ['target', '_self', '_self'],
            'text alignment' => ['textAlign', 'left', 'left'],
            'text decoration' => ['textDecoration', 'underline', 'underline'],
            'text transform' => ['textTransform', 'uppercase', 'uppercase'],
            'title' => ['title', 'John Doe', 'John Doe'],
            'vertical alignment' => ['verticalAlign', 'top', 'top'],
            'width' => ['width', '200px', '200px'],
            'width as a number' => ['width', 200, '200'],
        ];
    }

    /**
     * Attributes of a button, with the width of its text.
     *
     * @return array<string, array{array<string, string>, string|null}>
     */
    public static function widths(): array
    {
        return [
            'no attributes' => [[], null],
            'pixels' => [['width' => '200px'], '150px'],
            'pixels with decimals' => [['width' => '200.7px'], '150px'],
            'no unit' => [['width' => '200'], '150px'],
            'percent' => [['width' => '50%'], null],
            'empty' => [['width' => ''], null],
            'no number' => [['width' => 'auto'], null],
            'unit MJML does not allow' => [['width' => '20em'], null],
            'narrower than the padding' => [['width' => '40px'], '-10px'],
            'same padding on every side' => [['innerPadding' => '10px', 'width' => '200px'], '180px'],
            'padding by side' => [['innerPadding' => '1px 2px 3px 4px', 'width' => '200px'], '194px'],
            'no padding' => [['innerPadding' => '0', 'width' => '200px'], '200px'],
            'padding around the button' => [['padding' => '10px 100px', 'width' => '200px'], '150px'],
            'border' => [['border' => '5px solid #000000', 'width' => '200px'], '140px'],
            'border by side' => [['borderLeft' => '10px solid #000000', 'width' => '200px'], '140px'],
            'border above and below' => [['borderBottom' => '5px solid #000000', 'borderTop' => '5px solid #000000', 'width' => '200px'], '150px'],
        ];
    }

    /**
     * Attributes of a button, by parameter.
     *
     * @return array<string, mixed>
     */
    private function attributes(Button $button): array
    {
        return Collection::make((new ReflectionMethod($button, '__construct'))->getParameters())
            ->mapWithKeys(fn (ReflectionParameter $parameter): array => [$parameter->name => $button->{$parameter->name}])
            ->all();
    }
}
