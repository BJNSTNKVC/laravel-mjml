<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Text\Tests\Unit;

use Bjnstnkvc\Mjml\Components\Text\View\Components\Text;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use ReflectionParameter;

class TextTest extends TestCase
{
    #[Test]
    public function it_has_the_defaults_of_mjml(): void
    {
        $this->assertSame(
            [
                'align' => 'left',
                'color' => '#000000',
                'fontFamily' => 'Ubuntu, Helvetica, Arial, sans-serif',
                'fontSize' => '13px',
                'lineHeight' => '1',
                'padding' => '10px 25px',
            ],
            Arr::where($this->attributes(Text::resolve([])), fn (mixed $value): bool => is_string($value)),
        );
    }

    #[Test]
    #[DataProvider('values')]
    public function it_accepts_an_attribute(string $attribute, string $value, string $expected): void
    {
        $this->assertSame($expected, $this->attributes(Text::resolve([$attribute => $value]))[$attribute]);
    }

    /**
     * Attributes with a value, and the one used.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function values(): array
    {
        return [
            'alignment' => ['align', 'justify', 'justify'],
            'color' => ['color', '#ff0000', '#ff0000'],
            'short color' => ['color', '#f00', '#ff0000'],
            'container background color' => ['containerBackgroundColor', '#f4f4f4', '#f4f4f4'],
            'short container background color' => ['containerBackgroundColor', '#abc', '#aabbcc'],
            'CSS classes' => ['cssClass', 'intro wide', 'intro wide'],
            'font family' => ['fontFamily', 'Helvetica, Arial, sans-serif', 'Helvetica, Arial, sans-serif'],
            'font size' => ['fontSize', '20px', '20px'],
            'font style' => ['fontStyle', 'italic', 'italic'],
            'font weight' => ['fontWeight', '700', '700'],
            'height' => ['height', '40px', '40px'],
            'letter spacing' => ['letterSpacing', '-0.5em', '-0.5em'],
            'line height' => ['lineHeight', '150%', '150%'],
            'padding' => ['padding', '5px 10px', '5px 10px'],
            'bottom padding' => ['paddingBottom', '10px', '10px'],
            'left padding' => ['paddingLeft', '10px', '10px'],
            'right padding' => ['paddingRight', '10px', '10px'],
            'top padding' => ['paddingTop', '10px', '10px'],
            'text decoration' => ['textDecoration', 'underline', 'underline'],
            'text transform' => ['textTransform', 'uppercase', 'uppercase'],
        ];
    }

    /**
     * Attributes of a text, by parameter.
     *
     * @return array<string, mixed>
     */
    private function attributes(Text $text): array
    {
        return Collection::make((new ReflectionMethod($text, '__construct'))->getParameters())
            ->mapWithKeys(fn (ReflectionParameter $parameter): array => [$parameter->name => $text->{$parameter->name}])
            ->all();
    }
}
