<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Navbar\Tests\Unit;

use Bjnstnkvc\Mjml\Components\Navbar\View\Components\Navbar;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use ReflectionParameter;

class NavbarTest extends TestCase
{
    #[Test]
    public function it_has_the_defaults_of_mjml(): void
    {
        $this->assertSame(
            [
                'align' => 'center',
                'icoAlign' => 'center',
                'icoClose' => '⊗',
                'icoColor' => '#000000',
                'icoFontFamily' => 'Ubuntu, Helvetica, Arial, sans-serif',
                'icoFontSize' => '30px',
                'icoLineHeight' => '30px',
                'icoOpen' => '☰',
                'icoPadding' => '10px',
                'icoTextDecoration' => 'none',
                'icoTextTransform' => 'uppercase',
            ],
            Arr::where($this->attributes(Navbar::resolve([])), fn (mixed $value): bool => is_string($value)),
        );
    }

    #[Test]
    #[DataProvider('values')]
    public function it_accepts_an_attribute(string $attribute, string|bool $value, string $expected): void
    {
        $this->assertSame($expected, $this->attributes(Navbar::resolve([$attribute => $value]))[$attribute]);
    }

    #[Test]
    public function it_folds_the_links_below_the_breakpoint(): void
    {
        $style = Navbar::resolve([])->headStyle('320px');

        $this->assertStringContainsString('@media only screen and (max-width:319px) {', $style);
        $this->assertStringContainsString('.mj-menu-checkbox[type="checkbox"] ~ .mj-inline-links { display: none !important; }', $style);
        $this->assertStringContainsString('.mj-menu-checkbox[type="checkbox"] ~ .mj-inline-links > a { display: block !important; }', $style);
    }

    /**
     * Attributes with a value, and the one used.
     *
     * @return array<string, array{string, string|bool, string}>
     */
    public static function values(): array
    {
        return [
            'alignment' => ['align', 'left', 'left'],
            'base address' => ['baseUrl', 'https://example.com?a=1&amp;b=', 'https://example.com?a=1&b='],
            'container background color' => ['containerBackgroundColor', '#f4f4f4', '#f4f4f4'],
            'short container background color' => ['containerBackgroundColor', '#abc', '#aabbcc'],
            'CSS classes' => ['cssClass', 'menu wide', 'menu wide'],
            'menu icon' => ['hamburger', 'hamburger', 'hamburger'],
            'menu icon as a boolean' => ['hamburger', true, 'true'],
            'no menu icon as a boolean' => ['hamburger', false, 'false'],
            'icon alignment' => ['icoAlign', 'right', 'right'],
            'closing icon' => ['icoClose', '&#10005;', '✕'],
            'icon color' => ['icoColor', '#ff0000', '#ff0000'],
            'short icon color' => ['icoColor', '#abc', '#aabbcc'],
            'icon font family' => ['icoFontFamily', 'Arial, sans-serif', 'Arial, sans-serif'],
            'icon font size' => ['icoFontSize', '40px', '40px'],
            'icon line height' => ['icoLineHeight', '40px', '40px'],
            'opening icon' => ['icoOpen', 'Menu', 'Menu'],
            'icon padding' => ['icoPadding', '5px', '5px'],
            'bottom icon padding' => ['icoPaddingBottom', '5px', '5px'],
            'left icon padding' => ['icoPaddingLeft', '5px', '5px'],
            'right icon padding' => ['icoPaddingRight', '5px', '5px'],
            'top icon padding' => ['icoPaddingTop', '5px', '5px'],
            'icon decoration' => ['icoTextDecoration', 'underline', 'underline'],
            'icon capitalization' => ['icoTextTransform', 'none', 'none'],
            'padding' => ['padding', '10px', '10px'],
            'bottom padding' => ['paddingBottom', '10px', '10px'],
            'left padding' => ['paddingLeft', '10px', '10px'],
            'right padding' => ['paddingRight', '10px', '10px'],
            'top padding' => ['paddingTop', '10px', '10px'],
        ];
    }

    /**
     * Attributes of the component, by parameter.
     *
     * @return array<string, mixed>
     */
    private function attributes(Navbar $navbar): array
    {
        return Collection::make((new ReflectionMethod($navbar, '__construct'))->getParameters())
            ->mapWithKeys(fn (ReflectionParameter $parameter): array => [$parameter->name => $navbar->{$parameter->name}])
            ->all();
    }
}
