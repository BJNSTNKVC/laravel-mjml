<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Expressions;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Expression;
use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Operand;
use Bjnstnkvc\Mjml\Converter\Translation\Enums\Check;
use Bjnstnkvc\Mjml\Converter\Translation\Enums\Kind;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Literal;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Output;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Formula;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Reference;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Scope;
use Bjnstnkvc\Mjml\Exceptions\UnsupportedExpression;
use Illuminate\Support\Str;
use Override;

readonly class NunjucksExpression extends Expression
{
    /**
     * Words that are never the name of a value.
     */
    private const array KEYWORDS = ['and', 'or', 'not', 'if', 'else', 'in', 'is'];

    /**
     * Words for a value that isn't there.
     */
    private const array NOTHING = ['none', 'null', 'undefined'];

    /**
     * Operators that compare two values.
     */
    private const array COMPARISONS = ['==', '!=', '===', '!==', '<', '<=', '>', '>='];

    /**
     * Operators that calculate with values or join them.
     */
    private const array CALCULATIONS = ['+', '-', '~', '*', '/', '//', '%', '**'];

    /**
     * Filters that keep the HTML in a value.
     */
    private const array KEEPERS = ['capitalize', 'replace', 'striptags', 'title', 'trim', 'truncate'];

    /**
     * Values that have HTML.
     */
    private Markup $markup;

    /**
     * Create a new expression instance.
     *
     * @param  Tokens  $tokens  Tokens it reads, which are gone afterwards.
     * @param  Scope  $scope  Scope of the names in it.
     */
    public function __construct(Tokens $tokens, Scope $scope)
    {
        parent::__construct($tokens, $scope);

        $this->markup = new Markup;
    }

    /**
     * Read a value, or the choice between two.
     *
     * @throws UnsupportedExpression
     */
    public function value(): Operand
    {
        $value = $this->either();

        if (! $this->tokens->skip('if')) {
            return $value;
        }

        $condition = $this->either();
        $blank = $value->kind === Kind::Text ? Formula::text('') : Formula::blank();
        $other = $this->tokens->skip('else') ? $this->either() : $blank;
        $choice = Formula::choice($condition, $value, $other, Check::Something);

        if ($this->markup->includes($value, $other)) {
            $html = [$this->markup->print($value), $this->markup->print($other)];

            $this->markup->add($choice, Formula::choice($condition, ...$html, check: Check::Something));
        }

        return $choice;
    }

    /**
     * Read a value that an assignment gives a name.
     *
     * @throws UnsupportedExpression
     */
    #[Override]
    public function assigned(): Operand
    {
        return $this->plain($this->value());
    }

    /**
     * Read a value that is printed.
     *
     * @throws UnsupportedExpression
     */
    public function output(): Literal|Output
    {
        $value = $this->value();

        if (in_array($value->kind, [Kind::List, Kind::Unprintable], true)) {
            throw new UnsupportedExpression;
        }

        $text = $value instanceof Formula ? $value->text : null;
        $isSafe = $text !== null && ($this->markup->includes($value) || ! Str::isMatch('~[<>&"\']~', $text));

        return $isSafe ? new Literal($text) : $this->markup->output($value);
    }

    /**
     * Read values with "or" between them.
     *
     * @throws UnsupportedExpression
     */
    private function either(): Operand
    {
        $values = [$this->both()];

        while ($this->tokens->skip('or')) {
            $values[] = $this->both();
        }

        return count($values) > 1 ? Formula::any($this->allPlain($values), Check::Something) : $values[0];
    }

    /**
     * Read values with "and" between them.
     *
     * @throws UnsupportedExpression
     */
    private function both(): Operand
    {
        $values = [$this->negated()];

        while ($this->tokens->skip('and')) {
            $values[] = $this->negated();
        }

        return count($values) > 1 ? Formula::all($this->allPlain($values), Check::Something) : $values[0];
    }

    /**
     * Read a value with or without "not" in front.
     *
     * @throws UnsupportedExpression
     */
    private function negated(): Operand
    {
        if (! $this->tokens->skip('not')) {
            return $this->contained($this->tested($this->compared()));
        }

        if ($this->tokens->follow('not')) {
            return Formula::not($this->negated(), Check::Something);
        }

        $value = $this->filtered();

        // Nunjucks turns "not a == b" into "!a == b" in JavaScript, which compares the
        // opposite of the first value with the second. Nobody who writes that has
        // it in mind, so we will point it out instead of choosing one of both.
        if (in_array($this->tokens->next(), [...self::COMPARISONS, ...self::CALCULATIONS], true)) {
            throw new UnsupportedExpression;
        }

        return Formula::not($this->contained($this->tested($value)), Check::Something);
    }

    /**
     * Read what looks for a value in others, if anything.
     *
     * @throws UnsupportedExpression
     */
    private function contained(Operand $value): Operand
    {
        while (($isIn = $this->tokens->skip('in')) || $this->tokens->skip('not', 'in')) {
            $values = $this->tested($this->compared());
            $contains = Formula::call('Value::contains', Kind::Boolean, $values, $value);

            $value = $isIn ? $contains : Formula::not($contains);
        }

        return $value;
    }

    /**
     * Read the test of a value, if there is any.
     *
     * @throws UnsupportedExpression
     */
    private function tested(Operand $value): Operand
    {
        return $this->tokens->skip('is') ? $this->test($value) : $value;
    }

    /**
     * Read a test and apply it to a value.
     *
     * @throws UnsupportedExpression
     */
    private function test(Operand $value): Operand
    {
        $isOpposite = $this->tokens->skip('not');
        $name = $this->tokens->takeName();
        $arguments = $this->tokens->skip('(') ? $this->values(')') : [];

        [$same, $different] = $isOpposite ? ['!==', '==='] : ['===', '!=='];

        $test = match (count($arguments)) {
            0 => match ($name) {
                'defined' => Formula::operation($value, $different, Formula::nothing(), Kind::Boolean),
                'undefined', 'none', 'null' => Formula::operation($value, $same, Formula::nothing(), Kind::Boolean),
                'odd' => self::remainder($value, Formula::number('2'), $different),
                'even' => self::remainder($value, Formula::number('2'), $same),
                default => null,
            },
            1 => match ($name) {
                'divisibleby' => self::remainder($value, $arguments[0], $same),
                'equalto', 'eq', 'sameas' => self::compare($value, $same, $arguments[0]),
                'ne' => self::compare($value, $different, $arguments[0]),
                default => null,
            },
            default => throw new UnsupportedExpression,
        };

        if ($test instanceof Operand) {
            return $test;
        }

        $test = $arguments === [] ? self::check($name, $value) : self::size($name, $value, $arguments[0]);

        return $isOpposite ? Formula::not($test) : $test;
    }

    /**
     * Read a value, or the comparison of two.
     *
     * @throws UnsupportedExpression
     */
    private function compared(): Operand
    {
        $value = $this->joined();
        $operator = $this->tokens->takeOneOf(...self::COMPARISONS);

        return $operator === null ? $value : self::compare($value, $operator, $this->joined());
    }

    /**
     * Read values that are added up or joined.
     *
     * @throws UnsupportedExpression
     */
    private function joined(): Operand
    {
        $value = $this->product();

        while (($operator = $this->tokens->takeOneOf('+', '-', '~')) !== null) {
            $other = $this->product();

            $value = match ($operator) {
                '+' => self::add($value, $other),
                '-' => self::calculate($value, '-', $other),
                default => self::join($value, $other),
            };
        }

        return $value;
    }

    /**
     * Read values that are multiplied or divided.
     *
     * @throws UnsupportedExpression
     */
    private function product(): Operand
    {
        $value = $this->quotient();

        while (($operator = $this->tokens->takeOneOf('*', '/', '%')) !== null) {
            $other = $operator === '%' ? $this->power() : $this->quotient();

            // A division without decimals takes the remainders next to it along, which no
            // other operator does. That can't be written the same way in PHP, so it
            // will be left to those who know which of the two is meant to go first.
            if ($operator === '%' && $this->tokens->follow('//')) {
                throw new UnsupportedExpression;
            }

            $value = self::calculate($value, $operator, $other);
        }

        return $value;
    }

    /**
     * Read values that are divided without decimals.
     *
     * @throws UnsupportedExpression
     */
    private function quotient(): Operand
    {
        $value = $this->power();
        $isDivided = false;

        while ($this->tokens->skip('//')) {
            $quotient = Formula::call('floor', Kind::Number, self::calculate($value, '/', $this->power()));
            $value = Formula::call('intval', Kind::Number, $quotient);
            $isDivided = true;
        }

        return $isDivided && $this->tokens->follow('%') ? throw new UnsupportedExpression : $value;
    }

    /**
     * Read numbers that are raised to a power.
     *
     * @throws UnsupportedExpression
     */
    private function power(): Operand
    {
        $value = $this->filtered();

        while ($this->tokens->skip('**')) {
            $exponent = $this->filtered();

            self::requireNumbers($value, $exponent);

            $value = Formula::call('pow', Kind::Number, $value, $exponent);
        }

        return $value;
    }

    /**
     * Read a value with its filters.
     *
     * @throws UnsupportedExpression
     */
    private function filtered(): Operand
    {
        $value = $this->signed();

        while ($this->tokens->skip('|')) {
            $value = $this->filter($value);
        }

        return $value;
    }

    /**
     * Read a value with or without a sign in front.
     *
     * @throws UnsupportedExpression
     */
    private function signed(): Operand
    {
        if (! $this->tokens->skip('-')) {
            return $this->path();
        }

        $value = $this->path();

        self::requireNumbers($value);

        return Formula::negative($value);
    }

    /**
     * Read a value with the keys and methods after it.
     *
     * @throws UnsupportedExpression
     */
    private function path(): Operand
    {
        $value = $this->primary();

        while (($sign = $this->tokens->takeOneOf('.', '[')) !== null) {
            $value = $sign === '.' ? $this->attribute($value) : $this->subscript($value);
        }

        return $value;
    }

    /**
     * Read a value on its own.
     *
     * @throws UnsupportedExpression
     */
    private function primary(): Operand
    {
        $token = $this->tokens->take();

        return match (true) {
            $token === '(' => $this->group(),
            $token === '[' => Formula::list(...$this->allPlain($this->values(']'))),
            $token === '{' => Formula::map($this->sequence('}', fn (): array => $this->pair())),
            $token === 'true' => Formula::boolean(true),
            $token === 'false' => Formula::boolean(false),
            in_array($token, self::NOTHING, true) => Formula::blank(),
            Tokens::isQuoted($token) => Formula::text(self::text($token)),
            Tokens::isNumber($token) => Formula::number($token),
            in_array($token, self::KEYWORDS, true), ! Tokens::isName($token) => throw new UnsupportedExpression,
            $token === 'r' && $this->tokens->follow('/') => throw new UnsupportedExpression,
            $this->tokens->skip('(') => $this->function($token),
            $token === 'loop' => $this->loop(),
            default => $this->scope->find($token) ?? throw new UnsupportedExpression,
        };
    }

    /**
     * Read a key and its value.
     *
     * @return array{Operand, Operand}
     *
     * @throws UnsupportedExpression
     */
    private function pair(): array
    {
        $token = $this->tokens->take();

        $key = match (true) {
            Tokens::isQuoted($token) => self::text($token),
            Tokens::isName($token) => $token,
            default => throw new UnsupportedExpression,
        };

        $this->tokens->expect(':');

        return [Formula::text($key), $this->assigned()];
    }

    /**
     * Read the arguments of a function and call it.
     *
     * @throws UnsupportedExpression
     */
    private function function(string $name): Operand
    {
        $arguments = $this->values(')');
        $isRange = $name === 'range' && in_array(count($arguments), [1, 2, 3], true);

        return $isRange ? Formula::call('Value::range', Kind::List, ...$arguments) : throw new UnsupportedExpression;
    }

    /**
     * Read the rest of what Nunjucks tells about a loop.
     *
     * @throws UnsupportedExpression
     */
    private function loop(): Operand
    {
        $this->tokens->expect('.');

        return $this->progress($this->tokens->takeName()) ?? throw new UnsupportedExpression;
    }

    /**
     * Read a key or method after a dot.
     *
     * @throws UnsupportedExpression
     */
    private function attribute(Operand $value): Operand
    {
        $name = $this->tokens->take();

        if ($this->tokens->skip('(')) {
            return NunjucksMethod::apply($name, $value, $this->allPlain($this->values(')')));
        }

        if ($name === 'length' && in_array($value->kind, [Kind::Unknown, Kind::List, Kind::Text], true)) {
            return Reference::to($value)->length();
        }

        return self::follow(self::requireList($value), $name);
    }

    /**
     * Read a key between square brackets.
     *
     * @throws UnsupportedExpression
     */
    private function subscript(Operand $value): Reference
    {
        $list = self::requireList($value);
        $key = $this->value();

        $this->tokens->expect(']');

        return $key instanceof Formula && $key->text !== null ? self::follow($list, $key->text) : $list->lookup($key);
    }

    /**
     * Read a filter and apply it to a value.
     *
     * @throws UnsupportedExpression
     */
    private function filter(Operand $value): Operand
    {
        $name = $this->tokens->takeName();
        $arguments = $this->arguments();

        $this->allPlain(array_values($arguments));

        if (in_array($name, ['safe', 'e', 'escape', 'forceescape', 'nl2br'], true)) {
            return $arguments === [] ? $this->markUp($name, $value) : throw new UnsupportedExpression;
        }

        $hasHtml = $this->markup->includes($value);

        if ($hasHtml && in_array($name, ['default', 'd'], true)) {
            return $value;
        }

        $filtered = NunjucksFilter::apply($name, $value, $arguments);

        return $hasHtml && in_array($name, self::KEEPERS, true) ? $this->markup->add($filtered) : $filtered;
    }

    /**
     * Apply a filter that has to do with HTML.
     *
     * @throws UnsupportedExpression
     */
    private function markUp(string $filter, Operand $value): Operand
    {
        if ($value->isUnprintable()) {
            throw new UnsupportedExpression;
        }

        $hasHtml = $this->markup->includes($value);

        if ($filter === 'nl2br') {
            $lines = Formula::call('nl2br', Kind::Text, $value);

            return $hasHtml ? $this->markup->add($lines) : $lines;
        }

        return match (true) {
            $filter === 'forceescape' => $this->markup->escape($value),
            $hasHtml => $value,
            $filter === 'safe' => $this->markup->raw($value),
            default => $this->markup->escape($value),
        };
    }

    /**
     * Require values without HTML.
     *
     * @template T of list<Operand>
     *
     * @param  T  $values
     * @return T
     *
     * @throws UnsupportedExpression
     */
    private function allPlain(array $values): array
    {
        return $this->markup->includes(...$values) ? throw new UnsupportedExpression : $values;
    }

    /**
     * Require a value without HTML.
     *
     * @throws UnsupportedExpression
     */
    private function plain(Operand $value): Operand
    {
        return $this->markup->includes($value) ? throw new UnsupportedExpression : $value;
    }

    /**
     * Check what a value is.
     *
     * @throws UnsupportedExpression
     */
    private static function check(string $test, Operand $value): Operand
    {
        return match ($test) {
            'truthy' => Formula::call('Value::isSomething', Kind::Boolean, $value),
            'falsy' => Formula::call('Value::isNothing', Kind::Boolean, $value),
            'string' => Formula::call('is_string', Kind::Boolean, $value),
            default => throw new UnsupportedExpression,
        };
    }

    /**
     * Check which of two values is larger.
     *
     * @throws UnsupportedExpression
     */
    private static function size(string $test, Operand $value, Operand $other): Operand
    {
        $operator = match ($test) {
            'greaterthan', 'gt' => '>',
            'lessthan', 'lt' => '<',
            'ge' => '>=',
            'le' => '<=',
            default => throw new UnsupportedExpression,
        };

        return self::compare($value, $operator, $other);
    }

    /**
     * Compare two values.
     */
    private static function compare(Operand $value, string $operator, Operand $other): Operand
    {
        return match ($operator) {
            '==' => Formula::call('Value::alike', Kind::Boolean, $value, $other),
            '!=' => Formula::not(Formula::call('Value::alike', Kind::Boolean, $value, $other)),
            '===' => Formula::call('Value::identical', Kind::Boolean, $value, $other),
            '!==' => Formula::not(Formula::call('Value::identical', Kind::Boolean, $value, $other)),
            default => Formula::operation($value, $operator, $other, Kind::Boolean),
        };
    }

    /**
     * Add up two values, or join them as texts.
     *
     * @throws UnsupportedExpression
     */
    private static function add(Operand $value, Operand $other): Operand
    {
        if ($value->kind === Kind::Text || $other->kind === Kind::Text) {
            return self::join($value, $other);
        }

        if ($value->kind === Kind::Number || $other->kind === Kind::Number) {
            return self::calculate($value, '+', $other);
        }

        self::requireNumbers($value, $other);

        return Formula::call('Value::add', Kind::Unknown, $value, $other);
    }

    /**
     * Join two values into a text.
     *
     * @throws UnsupportedExpression
     */
    private static function join(Operand $value, Operand $other): Operand
    {
        if ($value->isUnprintable() || $other->isUnprintable()) {
            throw new UnsupportedExpression;
        }

        return Formula::operation($value, '.', $other, Kind::Text);
    }

    /**
     * Calculate with two numbers.
     *
     * @throws UnsupportedExpression
     */
    private static function calculate(Operand $value, string $operator, Operand $other): Operand
    {
        self::requireNumbers($value, $other);

        return Formula::operation($value, $operator, $other, Kind::Number);
    }

    /**
     * Require a value that can have others inside it.
     *
     * @throws UnsupportedExpression
     */
    private static function requireList(Operand $value): Reference
    {
        return in_array($value->kind, [Kind::Unknown, Kind::List], true)
            ? Reference::to($value)
            : throw new UnsupportedExpression;
    }
}
