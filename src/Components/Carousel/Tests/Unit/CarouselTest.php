<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Carousel\Tests\Unit;

use Bjnstnkvc\Mjml\Components\Carousel\View\Components\Carousel;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use ReflectionParameter;

class CarouselTest extends TestCase
{
    #[Test]
    public function it_has_the_defaults_of_mjml(): void
    {
        $this->assertSame(
            [
                'align' => 'center',
                'borderRadius' => '6px',
                'iconWidth' => '44px',
                'tbBorder' => '2px solid transparent',
                'tbBorderRadius' => '6px',
                'tbHoverBorderColor' => '#fead0d',
                'tbSelectedBorderColor' => '#cccccc',
                'thumbnails' => 'visible',
            ],
            Arr::where($this->attributes(Carousel::resolve([])), fn (mixed $value): bool => is_string($value)),
        );
    }

    #[Test]
    #[DataProvider('values')]
    public function it_accepts_an_attribute(string $attribute, string $value, string $expected): void
    {
        $this->assertSame($expected, $this->attributes(Carousel::resolve([$attribute => $value]))[$attribute]);
    }

    #[Test]
    public function it_adds_no_styles_to_the_head_without_images(): void
    {
        $this->assertSame('', Carousel::resolve([])->componentHeadStyle('480px'));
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
            'border radius' => ['borderRadius', '50%', '50%'],
            'container background color' => ['containerBackgroundColor', '#f4f4f4', '#f4f4f4'],
            'short container background color' => ['containerBackgroundColor', '#abc', '#aabbcc'],
            'CSS classes' => ['cssClass', 'photos wide', 'photos wide'],
            'icon width' => ['iconWidth', '20px', '20px'],
            'left icon' => ['leftIcon', 'https://example.com/left.png?a=1&amp;b=2', 'https://example.com/left.png?a=1&b=2'],
            'padding' => ['padding', '10px', '10px'],
            'bottom padding' => ['paddingBottom', '10px', '10px'],
            'left padding' => ['paddingLeft', '10px', '10px'],
            'right padding' => ['paddingRight', '10px', '10px'],
            'top padding' => ['paddingTop', '10px', '10px'],
            'right icon' => ['rightIcon', 'https://example.com/right.png?a=1&amp;b=2', 'https://example.com/right.png?a=1&b=2'],
            'thumbnail border' => ['tbBorder', '1px solid #cccccc', '1px solid #cccccc'],
            'thumbnail border radius' => ['tbBorderRadius', '50%', '50%'],
            'hover color' => ['tbHoverBorderColor', '#ff0000', '#ff0000'],
            'short hover color' => ['tbHoverBorderColor', '#abc', '#aabbcc'],
            'selected color' => ['tbSelectedBorderColor', '#ff0000', '#ff0000'],
            'short selected color' => ['tbSelectedBorderColor', '#abc', '#aabbcc'],
            'thumbnail width' => ['tbWidth', '80px', '80px'],
            'thumbnails' => ['thumbnails', 'supported', 'supported'],
        ];
    }

    /**
     * Attributes of the component, by parameter.
     *
     * @return array<string, mixed>
     */
    private function attributes(Carousel $component): array
    {
        return Collection::make((new ReflectionMethod($component, '__construct'))->getParameters())
            ->mapWithKeys(fn (ReflectionParameter $parameter): array => [$parameter->name => $component->{$parameter->name}])
            ->all();
    }
}
