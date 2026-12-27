<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Navbar\Tests\Unit;

use Bjnstnkvc\Mjml\Components\Navbar\View\Components\NavbarLink;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use ReflectionParameter;

class NavbarLinkTest extends TestCase
{
    #[Test]
    public function it_has_the_defaults_of_mjml(): void
    {
        $this->assertSame(
            [
                'color' => '#000000',
                'fontFamily' => 'Ubuntu, Helvetica, Arial, sans-serif',
                'fontSize' => '13px',
                'fontWeight' => 'normal',
                'lineHeight' => '22px',
                'padding' => '15px 10px',
                'target' => '_blank',
                'textDecoration' => 'none',
                'textTransform' => 'uppercase',
            ],
            Arr::where($this->attributes(NavbarLink::resolve([])), fn (mixed $value): bool => is_string($value)),
        );
    }

    #[Test]
    #[DataProvider('values')]
    public function it_accepts_an_attribute(string $attribute, string $value, string $expected): void
    {
        $this->assertSame($expected, $this->attributes(NavbarLink::resolve([$attribute => $value]))[$attribute]);
    }

    /**
     * @param  array<string, string>  $attributes
     */
    #[Test]
    #[DataProvider('links')]
    public function it_links_to_an_address(array $attributes, ?string $expected): void
    {
        $this->assertSame($expected, NavbarLink::resolve($attributes)->link());
    }

    /**
     * Attributes with a value, and the one used.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function values(): array
    {
        return [
            'color' => ['color', '#ff0000', '#ff0000'],
            'short color' => ['color', '#abc', '#aabbcc'],
            'CSS classes' => ['cssClass', 'link last', 'link last'],
            'font family' => ['fontFamily', 'Arial, sans-serif', 'Arial, sans-serif'],
            'font size' => ['fontSize', '16px', '16px'],
            'font style' => ['fontStyle', 'italic', 'italic'],
            'font weight' => ['fontWeight', '700', '700'],
            'address' => ['href', 'https://example.com?a=1&amp;b=2', 'https://example.com?a=1&b=2'],
            'letter spacing' => ['letterSpacing', '-0.5px', '-0.5px'],
            'line height' => ['lineHeight', '30px', '30px'],
            'name' => ['name', 'shop', 'shop'],
            'padding' => ['padding', '10px', '10px'],
            'bottom padding' => ['paddingBottom', '10px', '10px'],
            'left padding' => ['paddingLeft', '10px', '10px'],
            'right padding' => ['paddingRight', '10px', '10px'],
            'top padding' => ['paddingTop', '10px', '10px'],
            'relationship' => ['rel', 'noopener', 'noopener'],
            'target' => ['target', '_self', '_self'],
            'text decoration' => ['textDecoration', 'underline', 'underline'],
            'text transform' => ['textTransform', 'none', 'none'],
        ];
    }

    /**
     * Attributes and the address linked to.
     *
     * @return array<string, array{array<string, string>, string|null}>
     */
    public static function links(): array
    {
        return [
            'none' => [[], null],
            'empty' => [['href' => ''], ''],
            'address' => [['href' => 'https://example.com'], 'https://example.com'],
        ];
    }

    /**
     * Attributes of the link, by parameter.
     *
     * @return array<string, mixed>
     */
    private function attributes(NavbarLink $link): array
    {
        return Collection::make((new ReflectionMethod($link, '__construct'))->getParameters())
            ->mapWithKeys(fn (ReflectionParameter $parameter): array => [$parameter->name => $link->{$parameter->name}])
            ->all();
    }
}
