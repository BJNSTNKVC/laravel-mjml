<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Social\Tests\Unit;

use Bjnstnkvc\Mjml\Components\Social\View\Components\SocialElement;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use ReflectionParameter;

class SocialElementTest extends TestCase
{
    #[Test]
    public function it_has_the_defaults_of_mjml(): void
    {
        $this->assertSame(
            [
                'align' => 'left',
                'alt' => '',
                'border' => '0',
                'borderRadius' => '3px',
                'color' => '#000000',
                'fontFamily' => 'Ubuntu, Helvetica, Arial, sans-serif',
                'fontSize' => '13px',
                'iconPosition' => 'left',
                'lineHeight' => '1',
                'padding' => '4px',
                'target' => '_blank',
                'textDecoration' => 'none',
                'textPadding' => '4px 4px 4px 0',
                'verticalAlign' => 'middle',
            ],
            Arr::where($this->attributes(SocialElement::resolve([])), fn (mixed $value): bool => is_string($value)),
        );
    }

    #[Test]
    #[DataProvider('values')]
    public function it_accepts_an_attribute(string $attribute, string $value, string $expected): void
    {
        $this->assertSame($expected, $this->attributes(SocialElement::resolve([$attribute => $value]))[$attribute]);
    }

    /**
     * @param  array<string, string>  $attributes
     */
    #[Test]
    #[DataProvider('links')]
    public function it_links_to_an_address(array $attributes, ?string $expected): void
    {
        $this->assertSame($expected, SocialElement::resolve($attributes)->link());
    }

    /**
     * @param  array<string, string>  $attributes
     */
    #[Test]
    #[DataProvider('icons')]
    public function it_has_an_icon_with_a_color(array $attributes, ?string $icon, ?string $color): void
    {
        $element = SocialElement::resolve($attributes);

        $this->assertSame($icon, $element->icon());
        $this->assertSame($color, $element->iconColor());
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
            'alternative text' => ['alt', 'John Doe', 'John Doe'],
            'background color' => ['backgroundColor', '#f4f4f4', '#f4f4f4'],
            'short background color' => ['backgroundColor', '#abc', '#aabbcc'],
            'border' => ['border', '1px solid #cccccc', '1px solid #cccccc'],
            'border radius' => ['borderRadius', '8px', '8px'],
            'color' => ['color', '#ff0000', '#ff0000'],
            'short color' => ['color', '#abc', '#aabbcc'],
            'CSS classes' => ['cssClass', 'network last', 'network last'],
            'font family' => ['fontFamily', 'Arial, sans-serif', 'Arial, sans-serif'],
            'font size' => ['fontSize', '16px', '16px'],
            'font style' => ['fontStyle', 'italic', 'italic'],
            'font weight' => ['fontWeight', '700', '700'],
            'address' => ['href', 'https://example.com', 'https://example.com'],
            'icon height' => ['iconHeight', '40px', '40px'],
            'icon padding' => ['iconPadding', '5px', '5px'],
            'icon position' => ['iconPosition', 'right', 'right'],
            'icon size' => ['iconSize', '30px', '30px'],
            'line height' => ['lineHeight', '30px', '30px'],
            'name' => ['name', 'facebook', 'facebook'],
            'padding' => ['padding', '10px', '10px'],
            'bottom padding' => ['paddingBottom', '10px', '10px'],
            'left padding' => ['paddingLeft', '10px', '10px'],
            'right padding' => ['paddingRight', '10px', '10px'],
            'top padding' => ['paddingTop', '10px', '10px'],
            'relationship' => ['rel', 'noopener', 'noopener'],
            'sizes' => ['sizes', '20px', '20px'],
            'source' => ['src', 'https://example.com/icon.png', 'https://example.com/icon.png'],
            'sources' => ['srcset', 'https://example.com/icon.png 2x', 'https://example.com/icon.png 2x'],
            'target' => ['target', '_self', '_self'],
            'text decoration' => ['textDecoration', 'underline', 'underline'],
            'text padding' => ['textPadding', '5px', '5px'],
            'title' => ['title', 'John Doe', 'John Doe'],
            'vertical alignment' => ['verticalAlign', 'top', 'top'],
        ];
    }

    /**
     * Attributes and the address linked to.
     *
     * @return array<string, array{array<string, string>, string|null}>
     */
    public static function links(): array
    {
        $href = 'https://example.com';

        return [
            'none' => [[], null],
            'network without an address' => [['name' => 'facebook'], null],
            'empty address' => [['name' => 'facebook', 'href' => ''], null],
            'address without a network' => [['href' => $href], $href],
            'network with sharing' => [['name' => 'facebook', 'href' => $href], "https://www.facebook.com/sharer/sharer.php?u={$href}"],
            'network with sharing turned off' => [['name' => 'facebook-noshare', 'href' => $href], $href],
            'network without sharing' => [['name' => 'github', 'href' => $href], $href],
            'unknown network' => [['name' => 'freddie', 'href' => $href], $href],
            'network in capitals' => [['name' => 'Facebook', 'href' => $href], $href],
        ];
    }

    /**
     * Attributes, with the address and color of the icon.
     *
     * @return array<string, array{array<string, string>, string|null, string|null}>
     */
    public static function icons(): array
    {
        $icon = 'http://localhost/vendor/mjml/social/facebook.png';

        return [
            'none' => [[], null, null],
            'network' => [['name' => 'facebook'], $icon, '#3b5998'],
            'network with sharing turned off' => [['name' => 'facebook-noshare'], $icon, '#3b5998'],
            'network with sharing turned off twice' => [['name' => 'facebook-noshare-noshare'], null, null],
            'unknown network' => [['name' => 'freddie'], null, null],
            'icon of its own' => [['name' => 'facebook', 'src' => 'https://example.com/icon.png'], 'https://example.com/icon.png', '#3b5998'],
            'color of its own' => [['name' => 'facebook', 'backgroundColor' => '#ff0000'], $icon, '#ff0000'],
            'empty icon and color' => [['name' => 'facebook', 'src' => '', 'backgroundColor' => ''], $icon, '#3b5998'],
        ];
    }

    /**
     * Attributes of a network, by parameter.
     *
     * @return array<string, mixed>
     */
    private function attributes(SocialElement $element): array
    {
        return Collection::make((new ReflectionMethod($element, '__construct'))->getParameters())
            ->mapWithKeys(fn (ReflectionParameter $parameter): array => [$parameter->name => $element->{$parameter->name}])
            ->all();
    }
}
