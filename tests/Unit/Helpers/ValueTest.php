<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Helpers;

use ArrayIterator;
use Bjnstnkvc\Mjml\Enums\Unit;
use Bjnstnkvc\Mjml\Helpers\Value;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Stringable;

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
     * @param  array<array-key, mixed>  $items
     */
    #[Test]
    #[DataProvider('collections')]
    public function it_goes_through_a_value(mixed $value, array $items): void
    {
        $this->assertSame($items, Value::items($value)->all());
        $this->assertSame(count($items), Value::count($value));
    }

    #[Test]
    #[DataProvider('pairs')]
    public function it_compares_values(mixed $value, mixed $other, bool $areEqual): void
    {
        $this->assertSame($areEqual, Value::equals($value, $other));
        $this->assertSame($areEqual, Value::equals($other, $value));
    }

    #[Test]
    #[DataProvider('contents')]
    public function it_looks_for_a_value_in_another(mixed $value, mixed $item, bool $isIn): void
    {
        $this->assertSame($isIn, Value::contains($value, $item));
    }

    #[Test]
    #[DataProvider('divisions')]
    public function it_finds_the_remainder_of_a_division(float|int|null $value, float|int $divisor, float|int $remainder): void
    {
        $this->assertSame((string) $remainder, (string) Value::remainder($value, $divisor));
    }

    #[Test]
    #[DataProvider('titles')]
    public function it_starts_each_word_with_a_capital(Stringable|int|string|null $value, string $title): void
    {
        $this->assertSame($title, Value::title($value));
    }

    #[Test]
    #[DataProvider('numbers')]
    public function it_rounds_a_number(float|string $number, int $decimals, float $rounded): void
    {
        $this->assertSame($rounded, Value::round($number, $decimals));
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

    /**
     * Values, with the items in them.
     *
     * @return array<string, array{mixed, array<array-key, mixed>}>
     */
    public static function collections(): array
    {
        return [
            'list' => [['John', 'Jane'], ['John', 'Jane']],
            'array with a length' => [['length' => '10px'], ['length' => '10px']],
            'collection' => [new Collection(['a' => 'John']), ['a' => 'John']],
            'iterator' => [new ArrayIterator(['John']), ['John']],
            'text' => ['Zoë', ['Z', 'o', 'ë']],
            'html' => [new HtmlString('Hi'), ['H', 'i']],
            'empty text' => ['', []],
            'nothing' => [null, []],
            'number' => [12, []],
        ];
    }

    /**
     * Values, with whether they are the same.
     *
     * @return array<string, array{mixed, mixed, bool}>
     */
    public static function pairs(): array
    {
        return [
            'texts' => ['paid', 'paid', true],
            'other texts' => ['paid', 'Paid', false],
            'texts with the same number' => ['1.0', '1', false],
            'number and a text' => [1, '1', false],
            'numbers' => [1, 1.0, true],
            'true and one' => [true, 1, true],
            'true and another number' => [true, 12, false],
            'true and a text' => [true, 'paid', false],
            'nothing' => [null, null, true],
            'nothing and an empty text' => [null, '', false],
            'nothing and false' => [null, false, false],
            'html and a text' => [new HtmlString('paid'), 'paid', true],
            'enum and a text' => [Unit::Pixel, Unit::Pixel->value, true],
            'lists' => [['a', 'b'], ['a', 'b'], true],
            'collection and a list' => [new Collection(['a']), ['a'], true],
            'other lists' => [['a', 'b'], ['b', 'a'], false],
        ];
    }

    /**
     * Values, with what to look for and the result.
     *
     * @return array<string, array{mixed, mixed, bool}>
     */
    public static function contents(): array
    {
        return [
            'item' => [['open', 'paid'], 'paid', true],
            'number' => [[1, 2], 2.0, true],
            'number as a text' => [[1, 2], '2', false],
            'enum' => [[Unit::Pixel->value], Unit::Pixel, true],
            'item of a filtered list' => [[1 => 'paid'], 'paid', true],
            'key' => [['status' => 'paid'], 'status', true],
            'value with a key' => [['status' => 'paid'], 'paid', false],
            'item of a collection' => [new Collection(['status' => 'paid']), 'paid', true],
            'part of a text' => ['john@example.com', '@', true],
            'nothing in a text' => ['John', '', true],
            'other text' => ['John', 'j', false],
            'part of html' => [new HtmlString('John'), 'oh', true],
            'missing value in a text' => ['John', null, false],
            'item of nothing' => [null, 'a', false],
        ];
    }

    /**
     * Numbers, with what divides them and what is left.
     *
     * @return array<string, array{float|int|null, float|int, float|int}>
     */
    public static function divisions(): array
    {
        return [
            'number' => [7, 3, 1],
            'number below zero' => [-7, 3, 2],
            'divisor below zero' => [7, -3, -2],
            'both below zero' => [-7, -3, -1],
            'nothing left' => [-6, 3, 0],
            'decimals' => [5.5, 2, 1.5],
            'decimals below zero' => [-5.5, 2, 0.5],
            'no decimals left' => [-6.0, 3, 0.0],
            'nothing' => [null, 3, 0],
        ];
    }

    /**
     * Texts, with their capitals.
     *
     * @return array<string, array{Stringable|int|string|null, string}>
     */
    public static function titles(): array
    {
        return [
            'words' => ['john DOE', 'John Doe'],
            'signs that start a word' => ['a-b (c) [d] {e} <f>', 'A-B (C) [D] {E} <F>'],
            'signs inside a word' => ["o'neil a.b c/d", "O'neil A.b C/d"],
            'accents and spaces' => ["élan  über\u{A0}zoë", "Élan  Über\u{A0}Zoë"],
            'number' => [12, '12'],
            'object' => [Str::of('jane'), 'Jane'],
            'nothing' => [null, ''],
        ];
    }

    /**
     * Numbers, with their decimals and what they are rounded to.
     *
     * @return array<string, array{float|string, int, float}>
     */
    public static function numbers(): array
    {
        return [
            'decimals' => [19.987, 2, 19.99],
            'half that is a little less' => [1.005, 2, 1.0],
            'half' => [2.5, 0, 2.0],
            'text' => ['7.46', 1, 7.5],
        ];
    }
}
