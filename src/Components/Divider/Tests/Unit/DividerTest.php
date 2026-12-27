<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Divider\Tests\Unit;

use Bjnstnkvc\Mjml\Components\Divider\View\Components\Divider;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use ReflectionParameter;

class DividerTest extends TestCase
{
    #[Test]
    public function it_has_the_defaults_of_mjml(): void
    {
        $this->assertSame(
            [
                'align' => 'center',
                'borderColor' => '#000000',
                'borderStyle' => 'solid',
                'borderWidth' => '4px',
                'padding' => '10px 25px',
                'width' => '100%',
            ],
            Arr::where($this->attributes(Divider::resolve([])), fn (mixed $value): bool => is_string($value)),
        );
    }

    #[Test]
    #[DataProvider('values')]
    public function it_accepts_an_attribute(string $attribute, string $value, string $expected): void
    {
        $this->assertSame($expected, $this->attributes(Divider::resolve([$attribute => $value]))[$attribute]);
    }

    /**
     * @param  array<string, string>  $attributes
     */
    #[Test]
    #[DataProvider('widths')]
    public function it_measures_the_line_for_outlook(array $attributes, string $expected): void
    {
        $this->assertSame($expected, Divider::resolve($attributes)->outlookWidth());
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
            'border color' => ['borderColor', 'red', 'red'],
            'short border color' => ['borderColor', '#abc', '#aabbcc'],
            'border style' => ['borderStyle', 'dashed', 'dashed'],
            'border width' => ['borderWidth', '1px', '1px'],
            'container background color' => ['containerBackgroundColor', '#f4f4f4', '#f4f4f4'],
            'short container background color' => ['containerBackgroundColor', '#abc', '#aabbcc'],
            'CSS classes' => ['cssClass', 'line wide', 'line wide'],
            'padding' => ['padding', '5px 10px', '5px 10px'],
            'bottom padding' => ['paddingBottom', '10px', '10px'],
            'left padding' => ['paddingLeft', '10px', '10px'],
            'right padding' => ['paddingRight', '10px', '10px'],
            'top padding' => ['paddingTop', '10px', '10px'],
            'width' => ['width', '200px', '200px'],
            'width in percent' => ['width', '50%', '50%'],
        ];
    }

    /**
     * Attributes of a line in 600 pixels, with its length.
     *
     * @return array<string, array{array<string, string>, string}>
     */
    public static function widths(): array
    {
        return [
            'no attributes' => [[], '550px'],
            'pixels' => [['width' => '200px'], '200px'],
            'pixels with decimals' => [['width' => '200.5px'], '200.5px'],
            'more pixels than there are' => [['width' => '800px'], '800px'],
            'no unit' => [['width' => '200'], '200'],
            'percent' => [['width' => '50%'], '275px'],
            'percent that leaves decimals' => [['width' => '33%'], '181.5px'],
            'percent with decimals' => [['width' => '33.9%'], '181.5px'],
            'another unit' => [['width' => '10em'], '550px'],
            'no number' => [['width' => 'auto'], '550px'],
            'padding' => [['padding' => '10px 50px'], '500px'],
            'padding by side' => [['paddingLeft' => '0', 'paddingRight' => '75px'], '525px'],
            'padding in percent' => [['padding' => '10%'], '580px'],
            'padding above and below' => [['paddingBottom' => '40px', 'paddingTop' => '40px'], '550px'],
            'percent of what padding leaves' => [['padding' => '0', 'width' => '50%'], '300px'],
            'pixels with padding' => [['padding' => '10px 50px', 'width' => '200px'], '200px'],
        ];
    }

    /**
     * Attributes of a divider, by parameter.
     *
     * @return array<string, mixed>
     */
    private function attributes(Divider $divider): array
    {
        return Collection::make((new ReflectionMethod($divider, '__construct'))->getParameters())
            ->mapWithKeys(fn (ReflectionParameter $parameter): array => [$parameter->name => $divider->{$parameter->name}])
            ->all();
    }
}
