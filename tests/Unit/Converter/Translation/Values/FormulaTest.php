<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Converter\Translation\Values;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Operand;
use Bjnstnkvc\Mjml\Converter\Translation\Enums\Check;
use Bjnstnkvc\Mjml\Converter\Translation\Enums\Kind;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Formula;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Reference;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class FormulaTest extends TestCase
{
    /**
     * @param  list<string>  $variables
     */
    #[Test]
    #[DataProvider('formulas')]
    public function it_writes_a_value_in_php(Operand $formula, string $php, string $optional, string $condition, array $variables): void
    {
        $this->assertSame($php, $formula->php());
        $this->assertSame($optional, $formula->optional());
        $this->assertSame($condition, $formula->condition());
        $this->assertSame($variables, $formula->variables);
        $this->assertNull($formula->name());
    }

    #[Test]
    #[DataProvider('texts')]
    public function it_writes_a_text_that_blade_never_runs(string $text, string $php): void
    {
        $formula = Formula::text($text);

        $this->assertSame($php, $formula->php());
        $this->assertSame($text, $formula->text);
    }

    #[Test]
    public function it_writes_a_value_to_go_through(): void
    {
        $a = Reference::variable('a');
        $list = Formula::list($a);

        $this->assertSame('[$a ?? null]', $list->items());
        $this->assertSame('$a ?? [$a ?? null]', Formula::fallback($a, $list)->items());
        $this->assertSame('(Value::isTruthy($a ?? null) ? ($a ?? null) : ($a ?? null)) ?? []', Formula::choice($a, $a, $a)->items());
    }

    #[Test]
    public function it_only_adds_the_brackets_that_php_needs(): void
    {
        $a = Reference::variable('a');
        $sum = Formula::operation($a, '-', $a, Kind::Number);
        $product = Formula::operation($a, '*', $a, Kind::Number);

        $this->assertSame('$a - $a - $a', Formula::operation($sum, '-', $a, Kind::Number)->php());
        $this->assertSame('$a - ($a - $a)', Formula::operation($a, '-', $sum, Kind::Number)->php());
        $this->assertSame('($a - $a) * $a', Formula::operation($sum, '*', $a, Kind::Number)->php());
        $this->assertSame('$a - $a * $a', Formula::operation($a, '-', $product, Kind::Number)->php());
        $this->assertSame('-($a - $a)', Formula::negative($sum)->php());
        $this->assertSame('($a > $a) === $a', Formula::operation(Formula::operation($a, '>', $a, Kind::Boolean), '===', $a, Kind::Boolean)->php());
    }

    #[Test]
    public function it_checks_values_as_a_language_does(): void
    {
        $a = Reference::variable('a');
        $b = Reference::variable('b');
        $any = Formula::any([$a, $b], Check::Something);

        $this->assertSame('Value::isSomething($a ?? null) ? $a : $b', $any->php());
        $this->assertSame('Value::isSomething($a ?? null) || Value::isSomething($b ?? null)', $any->condition(Check::Something));
        $this->assertSame('Value::isSomething($a ?? null) ? $b : $a', Formula::all([$a, $b], Check::Something)->php());
        $this->assertSame('Value::isSomething($a ?? null) ? $b : $a', Formula::choice($a, $b, $a, Check::Something)->php());
        $this->assertSame('Value::isNothing($a ?? null)', Formula::not($a, Check::Something)->php());
        $this->assertSame('! (Value::isSomething($a ?? null) || Value::isSomething($b ?? null))', Formula::not($any, Check::Something)->php());
    }

    #[Test]
    public function it_takes_the_items_of_a_collection(): void
    {
        $items = Formula::call('Value::items', Kind::List, Reference::variable('a'));
        $list = Formula::contents($items);

        $this->assertSame($items, $list->collection);
        $this->assertSame('Value::items($a)->all()', $list->php());
        $this->assertNotInstanceOf(Operand::class, $items->collection);
    }

    #[Test]
    public function it_copies_a_value_that_can_be_of_any_kind(): void
    {
        $isSame = Formula::operation(Reference::variable('a'), '==', Formula::number('1'), Kind::Boolean);

        $this->assertSame(Kind::Unknown, $isSame->untyped()->kind);
        $this->assertSame('$a == 1', $isSame->untyped()->php());
        $this->assertSame('($a == 1) . $a', Formula::operation($isSame->untyped(), '.', Reference::variable('a'), Kind::Text)->php());
    }

    /**
     * Formulas, with their PHP, their condition and their variables.
     *
     * @return array<string, array{Operand, string, string, string, list<string>}>
     */
    public static function formulas(): array
    {
        $a = Reference::variable('a');
        $b = Reference::variable('b');
        $isLast = Reference::loop('last', isBoolean: true);

        return [
            'number' => [Formula::number('5'), '5', '5', 'Value::isTruthy(5)', []],
            'true' => [Formula::boolean(true), 'true', 'true', 'true', []],
            'nothing' => [Formula::nothing(), 'null', 'null', 'Value::isTruthy(null)', []],
            'blank' => [Formula::blank(), 'null', 'null', 'Value::isTruthy(null)', []],
            'call' => [Formula::call('abs', Kind::Number, $a), 'abs($a)', 'abs($a ?? null)', 'Value::isTruthy(abs($a ?? null))', ['a']],
            'methods for texts' => [
                Formula::fluent(Formula::fluent($a, 'trim'), 'upper'),
                'Str::of($a)->trim()->upper()',
                'Str::of($a ?? null)->trim()->upper()',
                'Value::isTruthy(Str::of($a ?? null)->trim()->upper())',
                ['a'],
            ],
            'values that take turns' => [
                Formula::cycle(Reference::loop('index'), [$a, $b]),
                '[$a, $b][$loop->index % 2]',
                '[$a ?? null, $b ?? null][$loop->index % 2]',
                'Value::isTruthy([$a ?? null, $b ?? null][$loop->index % 2])',
                ['a', 'b'],
            ],
            'values that take turns by a variable' => [
                Formula::cycle($a, [$b]),
                '[$b][$a % 1]',
                '[$b ?? null][($a ?? null) % 1]',
                'Value::isTruthy([$b ?? null][($a ?? null) % 1])',
                ['a', 'b'],
            ],
            'list with keys' => [
                Formula::map([[Formula::text('key'), $a], [$b, $a]]),
                "['key' => \$a, \$b => \$a]",
                "['key' => \$a ?? null, \$b ?? null => \$a ?? null]",
                "Value::isTruthy(['key' => \$a ?? null, \$b ?? null => \$a ?? null])",
                ['a', 'b'],
            ],
            'arrow function' => [
                Formula::arrow(['c', 'd'], $a),
                'fn ($c, $d) => $a ?? null',
                'fn ($c, $d) => $a ?? null',
                'Value::isTruthy(fn ($c, $d) => $a ?? null)',
                ['a'],
            ],
            'value as php sees it' => [Formula::truth($a), '$a ?? null', '$a ?? null', '$a ?? null', ['a']],
            'boolean as php sees it' => [Formula::truth($isLast), '$loop->last', '$loop->last', '$loop->last', []],
            'choice by a value as php sees it' => [
                Formula::choice(Formula::truth($a), $b, Formula::nothing()),
                '($a ?? null) ? $b : null',
                '($a ?? null) ? ($b ?? null) : null',
                '(($a ?? null) ? Value::isTruthy($b ?? null) : Value::isTruthy(null))',
                ['a', 'b'],
            ],
            'any' => [
                Formula::any([$a, $b]),
                'Value::isTruthy($a ?? null) ? $a : $b',
                'Value::isTruthy($a ?? null) ? ($a ?? null) : ($b ?? null)',
                'Value::isTruthy($a ?? null) || Value::isTruthy($b ?? null)',
                ['a', 'b'],
            ],
            'all' => [
                Formula::all([$a, $isLast, $isLast]),
                'Value::isTruthy($a ?? null) ? ($loop->last ? $loop->last : $loop->last) : $a',
                'Value::isTruthy($a ?? null) ? ($loop->last ? $loop->last : $loop->last) : ($a ?? null)',
                'Value::isTruthy($a ?? null) && $loop->last && $loop->last',
                ['a'],
            ],
            'all true or false' => [
                Formula::all([$isLast, Formula::not($a)]),
                '$loop->last && Value::isFalsy($a ?? null)',
                '$loop->last && Value::isFalsy($a ?? null)',
                '$loop->last && Value::isFalsy($a ?? null)',
                ['a'],
            ],
            'only one' => [Formula::any([$isLast]), '$loop->last', '$loop->last', '$loop->last', []],
            'opposite of several' => [
                Formula::not(Formula::any([$a, $b])),
                '! (Value::isTruthy($a ?? null) || Value::isTruthy($b ?? null))',
                '! (Value::isTruthy($a ?? null) || Value::isTruthy($b ?? null))',
                '! (Value::isTruthy($a ?? null) || Value::isTruthy($b ?? null))',
                ['a', 'b'],
            ],
            'opposite of an opposite' => [
                Formula::not(Formula::not($isLast)),
                '! (! $loop->last)',
                '! (! $loop->last)',
                '! (! $loop->last)',
                [],
            ],
        ];
    }

    /**
     * Texts, with their PHP.
     *
     * @return array<string, array{string, string}>
     */
    public static function texts(): array
    {
        return [
            'nothing' => ['', "''"],
            'words' => ['Hello, Zoë!', "'Hello, Zoë!'"],
            'directive' => ['@if', "chr(64).'if'"],
            'echo' => ['{{ a }}', "chr(123).chr(123).' a '.chr(125).chr(125)"],
            'quotes' => ["'\"\\", 'chr(39).chr(34).chr(92)'],
            'line break' => ["a\nb", "'a'.chr(10).'b'"],
            'attribute of a component' => [' :a', "' '.chr(58).'a'"],
            'colon after a word' => ['a: b', "'a: b'"],
            'variable' => ['$a', "'\$a'"],
        ];
    }
}
