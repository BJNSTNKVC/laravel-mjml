<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Values;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Operand;
use Bjnstnkvc\Mjml\Converter\Translation\Enums\Check;
use Bjnstnkvc\Mjml\Converter\Translation\Enums\Kind;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Override;

readonly class Formula extends Operand
{
    /**
     * Pattern of the characters that Blade could read as code.
     */
    private const string UNSAFE = '~([\x00-\x1F\x7F@{}<>"\'\\\\]|(?<!\S):)~';

    /**
     * Precedence of operators, from low to high.
     */
    private const array PRECEDENCE = ['.' => 1, '+' => 2, '-' => 2, '*' => 3, '/' => 3, '%' => 3, 'negative' => 4];

    /**
     * Create a new formula instance.
     *
     * @param  string  $php  Value in PHP.
     * @param  string  $optional  The same, when its variables may be missing.
     * @param  list<string>  $variables  Names of the variables it needs.
     * @param  Kind  $kind  Kind of the value.
     * @param  string|null  $operator  Operator with the lowest precedence in it.
     * @param  string|null  $condition  Condition that it is truthy, in PHP.
     * @param  bool  $isFluent  Whether it gives a fluent text.
     * @param  string|null  $text  Text that it always gives.
     * @param  Operand|null  $collection  Collection that it takes the items of.
     */
    private function __construct(
        private string $php,
        private string $optional,
        array $variables = [],
        Kind $kind = Kind::Unknown,
        private ?string $operator = null,
        private ?string $condition = null,
        private bool $isFluent = false,
        public ?string $text = null,
        public ?Operand $collection = null,
    ) {
        parent::__construct($variables, $kind);
    }

    /**
     * Create the formula of a text.
     */
    public static function text(string $text): self
    {
        // Blade looks for its own code inside of PHP texts too, and attributes can't
        // have every quote. Those characters are written as their number instead,
        // which works in any place and keeps them from ever being code there.
        $parts = Collection::make(preg_split(self::UNSAFE, $text, flags: PREG_SPLIT_DELIM_CAPTURE) ?: [])
            ->filter(fn (string $part): bool => $part !== '')
            ->map(fn (string $part): string => Str::isMatch(self::UNSAFE, $part) ? 'chr('.ord($part).')' : "'{$part}'");

        $php = $parts->isEmpty() ? "''" : $parts->implode('.');

        return new self($php, $php, kind: Kind::Text, operator: $parts->count() > 1 ? '.' : null, text: $text);
    }

    /**
     * Create the formula of a missing text.
     */
    public static function blank(): self
    {
        return new self('null', 'null', kind: Kind::Text);
    }

    /**
     * Create the formula of a number.
     */
    public static function number(string $number): self
    {
        return new self($number, $number, kind: Kind::Number, text: Str::contains($number, '.') ? null : $number);
    }

    /**
     * Create the formula of true or false.
     */
    public static function boolean(bool $value): self
    {
        $php = $value ? 'true' : 'false';

        return new self($php, $php, kind: Kind::Boolean);
    }

    /**
     * Create the formula of null.
     */
    public static function nothing(): self
    {
        return new self('null', 'null', kind: Kind::Unprintable);
    }

    /**
     * Create the formula of a list.
     */
    public static function list(Operand ...$items): self
    {
        return self::write(fn (callable $php): string => '['.self::arguments($items, $php).']', $items, Kind::List);
    }

    /**
     * Create the formula of a list with keys.
     *
     * @param  list<array{Operand, Operand}>  $items  Key and value of each item.
     */
    public static function map(array $items): self
    {
        return self::write(
            fn (callable $php): string => '['.Collection::make($items)
                ->map(fn (array $item): string => "{$php($item[0])} => {$php($item[1])}")
                ->implode(', ').']',
            array_merge(...$items),
            Kind::List,
        );
    }

    /**
     * Create the formula of an arrow function.
     *
     * @param  list<string>  $parameters  Variables that it takes.
     */
    public static function arrow(array $parameters, Operand $body): self
    {
        $names = Collection::make($parameters)->map(fn (string $parameter): string => "\${$parameter}")->implode(', ');
        $php = "fn ({$names}) => {$body->optional()}";

        return new self($php, $php, $body->variables, Kind::Unprintable);
    }

    /**
     * Create the formula of a value as a condition.
     */
    public static function truth(Operand $value): Operand
    {
        if ($value->isBoolean()) {
            return $value;
        }

        $php = $value->optional();
        $operator = $value instanceof self ? $value->operator : null;

        return new self($php, $php, $value->variables, Kind::Boolean, Str::endsWith($php, ' ?? null') ? '??' : $operator);
    }

    /**
     * Create the formula of values that take turns.
     *
     * @param  Operand  $index  Number of values before this one.
     * @param  non-empty-list<Operand>  $values
     */
    public static function cycle(Operand $index, array $values): self
    {
        $turn = self::operation($index, '%', self::number((string) count($values)), Kind::Number);

        return self::write(
            fn (callable $php): string => '['.self::arguments($values, $php)."][{$php($turn)}]",
            [$turn, ...$values],
            Kind::common(...Arr::map($values, fn (Operand $value): Kind => $value->kind)),
        );
    }

    /**
     * Create the formula of the items that pass a condition.
     *
     * @param  Operand  $items  Collection with the items.
     * @param  string  $names  Variables with an item and its key.
     * @param  string  $condition  Condition in PHP.
     * @param  list<string>  $variables  Names of the variables in the condition.
     */
    public static function filter(Operand $items, string $names, string $condition, array $variables): self
    {
        $php = "{$items->optional()}->filter(fn ({$names}): bool => {$condition})";
        $needed = Collection::make([...$items->variables, ...$variables])->unique();

        return new self($php, $php, array_values($needed->all()), Kind::List);
    }

    /**
     * Create the formula of a function with its arguments.
     */
    public static function call(string $function, Kind $kind, Operand ...$arguments): self
    {
        return self::write(fn (callable $php): string => $function.'('.self::arguments($arguments, $php).')', $arguments, $kind);
    }

    /**
     * Create the formula of a method on another value.
     */
    public static function method(Operand $value, string $method, Kind $kind, Operand ...$arguments): self
    {
        return self::write(
            fn (callable $php): string => "{$php($value)}->{$method}(".self::arguments($arguments, $php).')',
            [$value, ...$arguments],
            $kind,
        );
    }

    /**
     * Create the formula of all items in a collection.
     */
    public static function contents(Operand $collection): self
    {
        $formula = self::method($collection, 'all', Kind::List);

        return new self($formula->php, $formula->optional, $formula->variables, Kind::List, collection: $collection);
    }

    /**
     * Create the formula of a method for texts.
     */
    public static function fluent(Operand $text, string $method, Operand ...$arguments): self
    {
        $value = $text instanceof self && $text->isFluent ? $text : self::call('Str::of', Kind::Text, $text);
        $formula = self::method($value, $method, Kind::Text, ...$arguments);

        return new self($formula->php, $formula->optional, $formula->variables, $formula->kind, isFluent: true);
    }

    /**
     * Create the formula of an operator between two values.
     */
    public static function operation(Operand $value, string $operator, Operand $other, Kind $kind): self
    {
        return self::write(
            fn (callable $php): string => "{$php($value)} {$operator} {$php($other, true)}",
            [$value, $other],
            $kind,
            $operator,
        );
    }

    /**
     * Create the formula of a value below zero.
     */
    public static function negative(Operand $value): self
    {
        return self::write(fn (callable $php): string => "-{$php($value, true)}", [$value], Kind::Number, 'negative');
    }

    /**
     * Create the formula of a value with a fallback.
     */
    public static function fallback(Operand $value, Operand $other): self
    {
        return new self(
            php: $value->or($other->part()),
            optional: $value->or($other->part(isOptional: true)),
            variables: self::variablesOf([$value, $other]),
            kind: $other->kind === Kind::List ? Kind::List : Kind::common($value->kind, $other->kind),
            operator: '??',
        );
    }

    /**
     * Create the formula of a value that depends on another.
     *
     * @param  Check  $check  Check that tells whether a value counts as true.
     */
    public static function choice(Operand $condition, Operand $value, Operand $other, Check $check = Check::Truthy): self
    {
        $needsBrackets = $condition instanceof self && $condition->isLoose();
        $test = $needsBrackets ? "({$condition->condition($check)})" : $condition->condition($check);

        $formula = self::write(
            fn (callable $php): string => "{$test} ? {$php($value)} : {$php($other)}",
            [$value, $other],
            Kind::common($value->kind, $other->kind),
            '?:',
        );

        return new self(
            php: $formula->php,
            optional: $formula->optional,
            variables: self::variablesOf([$condition, $value, $other]),
            kind: $formula->kind,
            operator: '?:',
            condition: "({$test} ? {$value->condition($check)} : {$other->condition($check)})",
        );
    }

    /**
     * Create the formula of values with "and" between them.
     *
     * @param  non-empty-list<Operand>  $values
     * @param  Check  $check  Check that tells whether a value counts as true.
     */
    public static function all(array $values, Check $check = Check::Truthy): Operand
    {
        return self::junction($values, '&&', $check, fn (Operand $value, Operand $rest): Operand => self::choice($value, $rest, $value, $check));
    }

    /**
     * Create the formula of values with "or" between them.
     *
     * @param  non-empty-list<Operand>  $values
     * @param  Check  $check  Check that tells whether a value counts as true.
     */
    public static function any(array $values, Check $check = Check::Truthy): Operand
    {
        return self::junction($values, '||', $check, fn (Operand $value, Operand $rest): Operand => self::choice($value, $value, $rest, $check));
    }

    /**
     * Create the formula of a value with "not" in front.
     *
     * @param  Check  $check  Check that tells whether a value counts as true.
     */
    public static function not(Operand $value, Check $check = Check::Truthy): self
    {
        $isPlain = ! $value instanceof self || $value->condition === null;
        $php = $isPlain ? $check->opposite()->php($value) : "! {$value->clause($check)}";

        return new self($php, $php, $value->variables, Kind::Boolean, Str::startsWith($php, 'Value::') ? null : '!');
    }

    /**
     * Write the value in PHP.
     */
    public function php(): string
    {
        return $this->php;
    }

    /**
     * Write the value in PHP, even without its variable.
     */
    public function optional(): string
    {
        return $this->optional;
    }

    /**
     * Copy the value without its kind.
     */
    public function untyped(): self
    {
        return new self($this->php, $this->optional, $this->variables, operator: $this->operator, text: $this->text);
    }

    /**
     * Write the condition that the value passes a check.
     */
    #[Override]
    public function condition(Check $check = Check::Truthy): string
    {
        return $this->condition ?? parent::condition($check);
    }

    /**
     * Write the value in PHP as a list.
     */
    #[Override]
    public function items(): string
    {
        return $this->kind === Kind::List ? $this->optional : parent::items();
    }

    /**
     * Whether the value needs brackets next to an operator.
     */
    #[Override]
    protected function isCompound(string $php): bool
    {
        return $this->operator !== null;
    }

    /**
     * Join values with "and" or "or" between them.
     *
     * @param  non-empty-list<Operand>  $values
     * @param  callable(Operand, Operand): Operand  $choose  Chooses between a value and those after it.
     */
    private static function junction(array $values, string $operator, Check $check, callable $choose): Operand
    {
        if (count($values) === 1) {
            return $values[0];
        }

        $condition = Collection::make($values)
            ->map(fn (Operand $value): string => $value instanceof self ? $value->clause($check) : $value->condition($check))
            ->implode(" {$operator} ");

        $last = array_pop($values);
        $value = Collection::make($values)->reverse()->reduce(fn (Operand $rest, Operand $value): Operand => $choose($value, $rest), $last);
        $isBoolean = $value->isBoolean();

        return new self(
            php: $isBoolean ? $condition : $value->php(),
            optional: $isBoolean ? $condition : $value->optional(),
            variables: self::variablesOf([...$values, $last]),
            kind: $value->kind,
            operator: $operator,
            condition: $condition,
        );
    }

    /**
     * Write its condition, with brackets where needed.
     */
    private function clause(Check $check): string
    {
        $needsBrackets = in_array($this->operator, ['&&', '||'], true) || $this->isLoose();

        return $needsBrackets ? "({$this->condition($check)})" : $this->condition($check);
    }

    /**
     * Whether its condition needs brackets next to an operator.
     */
    private function isLoose(): bool
    {
        return $this->isBoolean() && $this->condition === null && in_array($this->operator, ['??', '?:'], true);
    }

    /**
     * Create a formula from others.
     *
     * @param  callable(callable(Operand, bool=): string): string  $write  Writes the formula with a function for its operands.
     * @param  array<array-key, Operand>  $operands
     * @param  string|null  $operator  Operator between them.
     */
    private static function write(callable $write, array $operands, Kind $kind, ?string $operator = null): self
    {
        $php = fn (bool $isOptional): callable => function (Operand $operand, bool $isLast = false) use ($operator, $isOptional): string {
            $needsBrackets = $operator !== null && (! $operand instanceof self || ! $operand->precedes($operator, $isLast));

            return match (true) {
                $needsBrackets => $operand->part($isOptional),
                $isOptional => $operand->optional(),
                default => $operand->php(),
            };
        };

        return new self($write($php(false)), $write($php(true)), self::variablesOf($operands), $kind, $operator);
    }

    /**
     * Whether it needs no brackets next to an operator.
     *
     * @param  bool  $isLast  Whether it comes after that operator.
     */
    private function precedes(string $operator, bool $isLast): bool
    {
        $own = self::PRECEDENCE[$this->operator ?? ''] ?? 0;
        $other = self::PRECEDENCE[$operator] ?? 0;

        return $own > $other || ($own === $other && $own > 0 && ! $isLast);
    }

    /**
     * Write the arguments of a function.
     *
     * @param  array<array-key, Operand>  $arguments
     * @param  callable(Operand): string  $php  Writes one of them.
     */
    private static function arguments(array $arguments, callable $php): string
    {
        return Collection::make($arguments)->map(fn (Operand $argument): string => $php($argument))->implode(', ');
    }

    /**
     * Names of the variables in formulas.
     *
     * @param  array<array-key, Operand>  $operands
     * @return list<string>
     */
    private static function variablesOf(array $operands): array
    {
        $variables = Collection::make($operands)->flatMap(fn (Operand $operand): array => $operand->variables)->unique();

        return array_values($variables->all());
    }
}
