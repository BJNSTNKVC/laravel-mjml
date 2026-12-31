<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Helpers;

use ArrayIterator;
use Bjnstnkvc\Mjml\Enums\Unit;
use Bjnstnkvc\Mjml\Helpers\Value;
use DateTime;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Carbon;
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
    public function it_tells_whether_a_value_counts_as_true(mixed $value, bool $isTruthy, bool $isPresent, bool $isSomething): void
    {
        $this->assertSame($isTruthy, Value::isTruthy($value));
        $this->assertSame(! $isTruthy, Value::isFalsy($value));
        $this->assertSame($isPresent, Value::isPresent($value));
        $this->assertSame(! $isPresent, Value::isMissing($value));
        $this->assertSame($isSomething, Value::isSomething($value));
        $this->assertSame(! $isSomething, Value::isNothing($value));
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
    #[DataProvider('comparisons')]
    public function it_compares_values_as_javascript_does(mixed $value, mixed $other, bool $areAlike, bool $areIdentical): void
    {
        $this->assertSame($areAlike, Value::alike($value, $other));
        $this->assertSame($areAlike, Value::alike($other, $value));
        $this->assertSame($areIdentical, Value::identical($value, $other));
        $this->assertSame($areIdentical, Value::identical($other, $value));
    }

    #[Test]
    #[DataProvider('sums')]
    public function it_adds_up_or_joins_values(mixed $value, mixed $other, float|int|string $sum): void
    {
        $this->assertSame($sum, Value::add($value, $other));
    }

    /**
     * @param  list<int|null>  $arguments
     * @param  list<int>  $numbers
     */
    #[Test]
    #[DataProvider('ranges')]
    public function it_lists_the_numbers_up_to_an_end(array $arguments, array $numbers): void
    {
        $this->assertSame($numbers, Value::range(...$arguments));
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
    public function it_only_starts_a_word_after_some_signs(): void
    {
        $this->assertSame('Anne-marie (doe)', Value::title('anne-marie (doe)', ''));
        $this->assertSame('Anne-Marie (doe)', Value::title('anne-marie (doe)', '-'));
    }

    #[Test]
    #[DataProvider('numbers')]
    public function it_rounds_a_number(float|string $number, int $decimals, float $rounded): void
    {
        $this->assertSame($rounded, Value::round($number, $decimals));
    }

    #[Test]
    #[DataProvider('counts')]
    public function it_counts_a_value_that_has_no_items(mixed $value, int $count): void
    {
        $this->assertSame([], Value::items($value)->all());
        $this->assertSame($count, Value::count($value));
    }

    #[Test]
    #[DataProvider('inclusions')]
    public function it_looks_for_a_value_as_php_does(mixed $value, mixed $item, bool $isIn): void
    {
        $this->assertSame($isIn, Value::includes($value, $item));
    }

    /**
     * @param  array<array-key, mixed>|string  $part
     */
    #[Test]
    #[DataProvider('slices')]
    public function it_takes_a_part_of_a_value(mixed $value, int $start, ?int $length, array|string $part): void
    {
        $this->assertSame($part, Value::slice($value, $start, $length));
    }

    #[Test]
    #[DataProvider('dates')]
    public function it_reads_a_date(mixed $value, ?string $timezone, string $date): void
    {
        $this->assertSame($date, Value::date($value, $timezone)->format('Y-m-d H:i T'));
    }

    #[Test]
    public function it_takes_nothing_for_the_date_of_now(): void
    {
        Carbon::setTestNow('2026-03-04 05:06');

        $this->assertSame('2026-03-04 05:06', Value::date()->format('Y-m-d H:i'));
        $this->assertSame('2026-03-04 05:06', Value::date(null)->format('Y-m-d H:i'));

        Carbon::setTestNow();
    }

    #[Test]
    public function it_leaves_a_date_as_it_is(): void
    {
        $date = new DateTime('2026-03-04 05:06', new DateTimeZone('UTC'));

        Value::date($date, 'Europe/Amsterdam')->modify('+1 day');

        $this->assertSame('2026-03-04 05:06 UTC', $date->format('Y-m-d H:i T'));
    }

    /**
     * Values, with whether they are truthy, present and something.
     *
     * @return array<string, array{mixed, bool, bool, bool}>
     */
    public static function values(): array
    {
        return [
            'nothing' => [null, false, false, false],
            'true' => [true, true, true, true],
            'false' => [false, false, false, false],
            'text' => ['John', true, true, true],
            'zero as text' => ['0', true, true, true],
            'empty text' => ['', false, false, false],
            'number' => [1, true, true, true],
            'zero' => [0, false, true, false],
            'zero with decimals' => [0.0, false, true, false],
            'not a number' => [NAN, false, false, false],
            'list' => [['John'], true, true, true],
            'empty list' => [[], false, false, true],
            'collection' => [new Collection(['John']), true, true, true],
            'empty collection' => [new Collection, false, false, true],
            'object' => [(object) [], true, true, true],
            'html' => [new HtmlString('John'), true, true, true],
            'empty html' => [new HtmlString(''), false, false, false],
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
     * Values, with whether they are alike and identical.
     *
     * @return array<string, array{mixed, mixed, bool, bool}>
     */
    public static function comparisons(): array
    {
        return [
            'texts' => ['paid', 'paid', true, true],
            'other texts' => ['1.0', '1', false, false],
            'number and a text' => [1, '1', true, false],
            'number and a text with spaces' => [1.5, ' 1.5 ', true, false],
            'number and a word' => [0, 'paid', false, false],
            'zero and an empty text' => [0, '', true, false],
            'numbers' => [1, 1.0, true, true],
            'true and one' => [true, 1, true, false],
            'booleans' => [true, true, true, true],
            'nothing' => [null, null, true, true],
            'nothing and zero' => [null, 0, false, false],
            'nothing and an empty text' => [null, '', false, false],
            'html and a text' => [new HtmlString('paid'), 'paid', true, true],
        ];
    }

    /**
     * Values, with what they add up to.
     *
     * @return array<string, array{mixed, mixed, float|int|string}>
     */
    public static function sums(): array
    {
        return [
            'numbers' => [1, 2.5, 3.5],
            'numbers as a text' => ['1', 2, 3],
            'number and nothing' => [1, null, 1],
            'nothing' => [null, null, 0],
            'texts' => ['a', 'b', 'ab'],
            'text and a number' => ['a', 1, 'a1'],
            'text and nothing' => ['a', null, 'a'],
            'text and html' => ['a', new HtmlString('b'), 'ab'],
            'text and a list' => ['a', ['b'], 'a'],
        ];
    }

    /**
     * Arguments of a range, with its numbers.
     *
     * @return array<string, array{list<int|null>, list<int>}>
     */
    public static function ranges(): array
    {
        return [
            'end' => [[3], [0, 1, 2]],
            'start and end' => [[1, 4], [1, 2, 3]],
            'step' => [[1, 6, 2], [1, 3, 5]],
            'step back' => [[3, 0, -1], [3, 2, 1]],
            'step of zero' => [[0, 2, 0], [0, 1]],
            'end before the start' => [[4, 1], []],
            'nothing' => [[null], []],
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
     * Values without items, with their count.
     *
     * @return array<string, array{mixed, int}>
     */
    public static function counts(): array
    {
        return [
            'number' => [12, 2],
            'true' => [true, 1],
            'nothing' => [null, 0],
            'object' => [(object) ['a' => 1], 0],
        ];
    }

    /**
     * Values, with what PHP looks for and the result.
     *
     * @return array<string, array{mixed, mixed, bool}>
     */
    public static function inclusions(): array
    {
        $item = (object) ['name' => 'John'];

        return [
            'item' => [['open', 'paid'], 'paid', true],
            'number as a text' => [[1, 2], '2', true],
            'key' => [['status' => 'paid'], 'status', false],
            'value with a key' => [['status' => 'paid'], 'paid', true],
            'item of a collection' => [new Collection(['paid']), 'paid', true],
            'object' => [[$item], $item, true],
            'other object that is the same' => [[$item], clone $item, false],
            'part of a text' => ['john@example.com', '@', true],
            'number in a text' => ['Order 42', 42, true],
            'part of html' => [new HtmlString('John'), 'oh', true],
            'html in a text' => ['John', new HtmlString('oh'), true],
            'other text' => ['John', 'j', false],
            'missing value in a text' => ['John', null, false],
            'item of nothing' => [null, 'a', false],
        ];
    }

    /**
     * Values, with the start and length of a part.
     *
     * @return array<string, array{mixed, int, int|null, array<array-key, mixed>|string}>
     */
    public static function slices(): array
    {
        return [
            'list' => [['a', 'b', 'c'], 1, 1, ['b']],
            'rest of a list' => [['a', 'b', 'c'], 1, null, ['b', 'c']],
            'list with keys' => [['a' => 1, 'b' => 2], 1, null, ['b' => 2]],
            'collection' => [new Collection(['a', 'b']), -1, null, ['b']],
            'text' => ['Zoë Doe', 1, 2, 'oë'],
            'end of a text' => ['Zoë', -1, null, 'ë'],
            'number' => [2026, 2, null, '26'],
            'html' => [new HtmlString('John'), 0, 2, 'Jo'],
            'nothing' => [null, 0, 2, ''],
        ];
    }

    /**
     * Values, with their time zone and date.
     *
     * @return array<string, array{mixed, string|null, string}>
     */
    public static function dates(): array
    {
        return [
            'text' => ['2026-03-04 05:06', null, '2026-03-04 05:06 UTC'],
            'text in another time zone' => ['2026-03-04 05:06', 'Europe/Amsterdam', '2026-03-04 06:06 CET'],
            'timestamp' => [1700000000, null, '2023-11-14 22:13 UTC'],
            'timestamp as a text' => ['1700000000', null, '2023-11-14 22:13 UTC'],
            'timestamp with decimals' => [1700000000.5, null, '2023-11-14 22:13 UTC'],
            'date' => [new DateTimeImmutable('2026-03-04 05:06 UTC'), 'Europe/Amsterdam', '2026-03-04 06:06 CET'],
            'object that is a text' => [Str::of('2026-03-04'), null, '2026-03-04 00:00 UTC'],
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
