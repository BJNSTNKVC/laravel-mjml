<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Accordion\Tests\Unit;

use Bjnstnkvc\Mjml\Components\Accordion\View\Components\AccordionTitle;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use ReflectionParameter;

class AccordionTitleTest extends TestCase
{
    #[Test]
    public function it_has_the_defaults_of_mjml(): void
    {
        $this->assertSame(
            [
                'fontSize' => '13px',
                'padding' => '16px',
            ],
            Arr::where($this->attributes(AccordionTitle::resolve([])), fn (mixed $value): bool => is_string($value)),
        );
    }

    #[Test]
    #[DataProvider('values')]
    public function it_accepts_an_attribute(string $attribute, string $value, string $expected): void
    {
        $this->assertSame($expected, $this->attributes(AccordionTitle::resolve([$attribute => $value]))[$attribute]);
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
            'border' => ['border', '1px solid #cccccc', '1px solid #cccccc'],
            'color' => ['color', '#ff0000', '#ff0000'],
            'short color' => ['color', '#abc', '#aabbcc'],
            'CSS classes' => ['cssClass', 'question wide', 'question wide'],
            'font family' => ['fontFamily', 'Arial, sans-serif', 'Arial, sans-serif'],
            'font size' => ['fontSize', '20px', '20px'],
            'font weight' => ['fontWeight', '700', '700'],
            'icon alignment' => ['iconAlign', 'top', 'top'],
            'icon height' => ['iconHeight', '20px', '20px'],
            'icon position' => ['iconPosition', 'left', 'left'],
            'closing icon text' => ['iconUnwrappedAlt', 'Close', 'Close'],
            'closing icon' => ['iconUnwrappedUrl', 'https://example.com/close.png?a=1&amp;b=2', 'https://example.com/close.png?a=1&b=2'],
            'icon width' => ['iconWidth', '20px', '20px'],
            'opening icon text' => ['iconWrappedAlt', 'Open', 'Open'],
            'opening icon' => ['iconWrappedUrl', 'https://example.com/open.png?a=1&amp;b=2', 'https://example.com/open.png?a=1&b=2'],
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
    private function attributes(AccordionTitle $component): array
    {
        return Collection::make((new ReflectionMethod($component, '__construct'))->getParameters())
            ->mapWithKeys(fn (ReflectionParameter $parameter): array => [$parameter->name => $component->{$parameter->name}])
            ->all();
    }
}
