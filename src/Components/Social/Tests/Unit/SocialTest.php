<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Social\Tests\Unit;

use Bjnstnkvc\Mjml\Components\Social\View\Components\Social;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use ReflectionParameter;

class SocialTest extends TestCase
{
    #[Test]
    public function it_has_the_defaults_of_mjml(): void
    {
        $this->assertSame(
            [
                'align' => 'center',
                'borderRadius' => '3px',
                'color' => '#333333',
                'fontFamily' => 'Ubuntu, Helvetica, Arial, sans-serif',
                'fontSize' => '13px',
                'iconSize' => '20px',
                'lineHeight' => '22px',
                'mode' => 'horizontal',
                'padding' => '10px 25px',
                'textDecoration' => 'none',
            ],
            Arr::where($this->attributes(Social::resolve([])), fn (mixed $value): bool => is_string($value)),
        );
    }

    #[Test]
    #[DataProvider('values')]
    public function it_accepts_an_attribute(string $attribute, string $value, string $expected): void
    {
        $this->assertSame($expected, $this->attributes(Social::resolve([$attribute => $value]))[$attribute]);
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
            'border' => ['border', '1px solid #cccccc', '1px solid #cccccc'],
            'border radius' => ['borderRadius', '8px', '8px'],
            'color' => ['color', '#ff0000', '#ff0000'],
            'short color' => ['color', '#abc', '#aabbcc'],
            'container background color' => ['containerBackgroundColor', '#f4f4f4', '#f4f4f4'],
            'short container background color' => ['containerBackgroundColor', '#abc', '#aabbcc'],
            'CSS classes' => ['cssClass', 'networks wide', 'networks wide'],
            'font family' => ['fontFamily', 'Arial, sans-serif', 'Arial, sans-serif'],
            'font size' => ['fontSize', '16px', '16px'],
            'font style' => ['fontStyle', 'italic', 'italic'],
            'font weight' => ['fontWeight', '700', '700'],
            'icon height' => ['iconHeight', '40px', '40px'],
            'icon padding' => ['iconPadding', '5px', '5px'],
            'icon size' => ['iconSize', '30px', '30px'],
            'inner padding' => ['innerPadding', '5px', '5px'],
            'line height' => ['lineHeight', '30px', '30px'],
            'mode' => ['mode', 'vertical', 'vertical'],
            'padding' => ['padding', '10px', '10px'],
            'bottom padding' => ['paddingBottom', '10px', '10px'],
            'left padding' => ['paddingLeft', '10px', '10px'],
            'right padding' => ['paddingRight', '10px', '10px'],
            'top padding' => ['paddingTop', '10px', '10px'],
            'text decoration' => ['textDecoration', 'underline', 'underline'],
            'text padding' => ['textPadding', '5px', '5px'],
        ];
    }

    /**
     * Attributes of the component, by parameter.
     *
     * @return array<string, mixed>
     */
    private function attributes(Social $social): array
    {
        return Collection::make((new ReflectionMethod($social, '__construct'))->getParameters())
            ->mapWithKeys(fn (ReflectionParameter $parameter): array => [$parameter->name => $social->{$parameter->name}])
            ->all();
    }
}
