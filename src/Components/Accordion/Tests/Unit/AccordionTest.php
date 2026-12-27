<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Accordion\Tests\Unit;

use Bjnstnkvc\Mjml\Components\Accordion\View\Components\Accordion;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use ReflectionParameter;

class AccordionTest extends TestCase
{
    #[Test]
    public function it_has_the_defaults_of_mjml(): void
    {
        $this->assertSame(
            [
                'border' => '2px solid black',
                'fontFamily' => 'Ubuntu, Helvetica, Arial, sans-serif',
                'iconAlign' => 'middle',
                'iconHeight' => '32px',
                'iconPosition' => 'right',
                'iconUnwrappedAlt' => '-',
                'iconWidth' => '32px',
                'iconWrappedAlt' => '+',
                'padding' => '10px 25px',
            ],
            Arr::where($this->attributes(Accordion::resolve([])), fn (mixed $value): bool => is_string($value)),
        );
    }

    #[Test]
    #[DataProvider('values')]
    public function it_accepts_an_attribute(string $attribute, string $value, string $expected): void
    {
        $this->assertSame($expected, $this->attributes(Accordion::resolve([$attribute => $value]))[$attribute]);
    }

    #[Test]
    public function it_folds_the_texts_where_clients_allow_it(): void
    {
        $style = Accordion::resolve([])->headStyle('480px');

        $this->assertStringContainsString('@media yahoo, only screen and (min-width:0) {', $style);
        $this->assertStringContainsString('.mj-accordion-checkbox[type="checkbox"] + * .mj-accordion-content { overflow: hidden; display: none; }', $style);
        $this->assertStringContainsString('.mj-accordion-checkbox:checked + * .mj-accordion-content { display: block; }', $style);
        $this->assertStringContainsString('@goodbye { @gmail }', $style);
    }

    /**
     * Attributes with a value, and the one used.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function values(): array
    {
        return [
            'alignment' => ['align', 'right', 'right'],
            'border' => ['border', '1px solid #cccccc', '1px solid #cccccc'],
            'container background color' => ['containerBackgroundColor', '#f4f4f4', '#f4f4f4'],
            'short container background color' => ['containerBackgroundColor', '#abc', '#aabbcc'],
            'CSS classes' => ['cssClass', 'question wide', 'question wide'],
            'font family' => ['fontFamily', 'Arial, sans-serif', 'Arial, sans-serif'],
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
    private function attributes(Accordion $component): array
    {
        return Collection::make((new ReflectionMethod($component, '__construct'))->getParameters())
            ->mapWithKeys(fn (ReflectionParameter $parameter): array => [$parameter->name => $component->{$parameter->name}])
            ->all();
    }
}
