<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Table\Tests\Unit;

use Bjnstnkvc\Mjml\Components\Table\View\Components\Table;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use ReflectionParameter;

class TableTest extends TestCase
{
    #[Test]
    public function it_has_the_defaults_of_mjml(): void
    {
        $this->assertSame(
            [
                'align' => 'left',
                'border' => 'none',
                'cellpadding' => '0',
                'cellspacing' => '0',
                'color' => '#000000',
                'fontFamily' => 'Ubuntu, Helvetica, Arial, sans-serif',
                'fontSize' => '13px',
                'lineHeight' => '22px',
                'padding' => '10px 25px',
                'tableLayout' => 'auto',
                'width' => '100%',
            ],
            Arr::where($this->attributes(Table::resolve([])), fn (mixed $value): bool => is_string($value)),
        );
    }

    #[Test]
    #[DataProvider('values')]
    public function it_accepts_an_attribute(string $attribute, mixed $value, string $expected): void
    {
        $this->assertSame($expected, $this->attributes(Table::resolve([$attribute => $value]))[$attribute]);
    }

    #[Test]
    #[DataProvider('widths')]
    public function it_reads_its_width(string $width, ?string $expected): void
    {
        $this->assertSame($expected, Table::resolve(['width' => $width])->tableWidth());
    }

    #[Test]
    #[DataProvider('spacings')]
    public function it_knows_if_there_is_space_between_the_cells(string $cellspacing, bool $expected): void
    {
        $this->assertSame($expected, Table::resolve(['cellspacing' => $cellspacing])->hasCellspacing());
    }

    /**
     * Attributes with a value, and the one used.
     *
     * @return array<string, array{string, mixed, string}>
     */
    public static function values(): array
    {
        return [
            'alignment' => ['align', 'center', 'center'],
            'border' => ['border', '1px solid #cccccc', '1px solid #cccccc'],
            'cell padding' => ['cellpadding', '10', '10'],
            'cell padding as a number' => ['cellpadding', 10, '10'],
            'cell spacing' => ['cellspacing', '5', '5'],
            'cell spacing as a number' => ['cellspacing', 5, '5'],
            'color' => ['color', '#1d3557', '#1d3557'],
            'short color' => ['color', '#abc', '#aabbcc'],
            'container background color' => ['containerBackgroundColor', '#f4f4f4', '#f4f4f4'],
            'short container background color' => ['containerBackgroundColor', '#abc', '#aabbcc'],
            'CSS classes' => ['cssClass', 'order wide', 'order wide'],
            'font family' => ['fontFamily', 'Arial, sans-serif', 'Arial, sans-serif'],
            'font size' => ['fontSize', '16px', '16px'],
            'line height' => ['lineHeight', '150%', '150%'],
            'padding' => ['padding', '5px 10px', '5px 10px'],
            'bottom padding' => ['paddingBottom', '10px', '10px'],
            'left padding' => ['paddingLeft', '10px', '10px'],
            'right padding' => ['paddingRight', '10px', '10px'],
            'top padding' => ['paddingTop', '10px', '10px'],
            'role' => ['role', 'presentation', 'presentation'],
            'table layout' => ['tableLayout', 'fixed', 'fixed'],
            'width' => ['width', '300px', '300px'],
            'width as a number' => ['width', 300, '300'],
        ];
    }

    /**
     * Widths, with the one in the HTML attribute.
     *
     * @return array<string, array{string, string|null}>
     */
    public static function widths(): array
    {
        return [
            'percent' => ['50%', '50%'],
            'percent with decimals' => ['33.33%', '33.33%'],
            'pixels' => ['300px', '300'],
            'pixels with decimals' => ['300.7px', '300'],
            'no unit' => ['300', '300'],
            'zero' => ['0', '0'],
            'automatic' => ['auto', 'auto'],
            'unit MJML does not allow' => ['20em', '20'],
            'no number' => ['wide', null],
            'empty' => ['', null],
        ];
    }

    /**
     * Cell spacings, and whether they leave space between the cells.
     *
     * @return array<string, array{string, bool}>
     */
    public static function spacings(): array
    {
        return [
            'zero' => ['0', false],
            'zero in pixels' => ['0px', false],
            'number' => ['5', true],
            'pixels' => ['5px', true],
            'less than one' => ['0.5', true],
            'no number' => ['none', false],
            'empty' => ['', false],
        ];
    }

    /**
     * Attributes of a table, by parameter.
     *
     * @return array<string, mixed>
     */
    private function attributes(Table $table): array
    {
        return Collection::make((new ReflectionMethod($table, '__construct'))->getParameters())
            ->mapWithKeys(fn (ReflectionParameter $parameter): array => [$parameter->name => $table->{$parameter->name}])
            ->all();
    }
}
