<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Helpers;

use Bjnstnkvc\Mjml\Helpers\Value;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ValueTest extends TestCase
{
    #[Test]
    #[DataProvider('values')]
    public function it_tells_whether_a_value_counts_as_true(mixed $value, bool $isTruthy, bool $isPresent): void
    {
        $this->assertSame($isTruthy, Value::isTruthy($value));
        $this->assertSame(! $isTruthy, Value::isFalsy($value));
        $this->assertSame($isPresent, Value::isPresent($value));
        $this->assertSame(! $isPresent, Value::isMissing($value));
    }

    #[Test]
    #[DataProvider('lengths')]
    public function it_measures_a_value(mixed $value, mixed $length): void
    {
        $this->assertSame($length, Value::length($value));
    }

    /**
     * Values, with whether they are truthy and present.
     *
     * @return array<string, array{mixed, bool, bool}>
     */
    public static function values(): array
    {
        return [
            'nothing' => [null, false, false],
            'true' => [true, true, true],
            'false' => [false, false, false],
            'text' => ['John', true, true],
            'zero as text' => ['0', true, true],
            'empty text' => ['', false, false],
            'number' => [1, true, true],
            'zero' => [0, false, true],
            'zero with decimals' => [0.0, false, true],
            'not a number' => [NAN, false, false],
            'list' => [['John'], true, true],
            'empty list' => [[], false, false],
            'collection' => [new Collection(['John']), true, true],
            'empty collection' => [new Collection, false, false],
            'object' => [(object) [], true, true],
            'html' => [new HtmlString('John'), true, true],
            'empty html' => [new HtmlString(''), false, false],
        ];
    }

    /**
     * Values, with their length.
     *
     * @return array<string, array{mixed, mixed}>
     */
    public static function lengths(): array
    {
        return [
            'text' => ['Zoë', 3],
            'list' => [['John', 'Jane'], 2],
            'collection' => [new Collection(['John']), 1],
            'array with a length' => [['length' => '10px', 'width' => '20px'], '10px'],
            'object with a length' => [(object) ['length' => 12], 12],
            'nothing' => [null, null],
        ];
    }
}
