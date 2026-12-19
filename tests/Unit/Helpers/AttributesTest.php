<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Helpers;

use Bjnstnkvc\Mjml\Helpers\Attributes;
use Illuminate\Support\HtmlString;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class AttributesTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $expected
     */
    #[Test]
    #[DataProvider('attributes')]
    public function it_unifies_how_attributes_are_written(string $name, mixed $value, array $expected): void
    {
        $this->assertSame($expected, Attributes::normalize([$name => $value]));
    }

    /**
     * Attributes before and after.
     *
     * @return array<string, array{string, mixed, array<string, mixed>}>
     */
    public static function attributes(): array
    {
        return [
            'name' => ['ico-font-size', '13px', ['icoFontSize' => '13px']],
            'name of a parameter' => ['icoFontSize', '13px', ['icoFontSize' => '13px']],
            'short color' => ['color', '#aBc', ['color' => '#aaBBcc']],
            'short color with another name' => ['container-background-color', '#abc', ['containerBackgroundColor' => '#aabbcc']],
            'long color' => ['color', '#abcdef', ['color' => '#abcdef']],
            'named color' => ['color', 'red', ['color' => 'red']],
            'short color elsewhere' => ['title', '#abc', ['title' => '#abc']],
            'number' => ['width', 300, ['width' => '300']],
            'true' => ['fluid-on-mobile', true, ['fluidOnMobile' => 'true']],
            'false' => ['fluid-on-mobile', false, ['fluidOnMobile' => 'false']],
            'empty' => ['padding', '', ['padding' => '']],
            'null' => ['padding', null, []],
            'entities' => ['alt', 'Tom &amp; Jerry', ['alt' => 'Tom & Jerry']],
            'object with text' => ['color', new HtmlString('#abc'), ['color' => '#aabbcc']],
            'list' => ['items', ['one'], ['items' => ['one']]],
        ];
    }
}
