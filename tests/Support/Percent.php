<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Support;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Statement;
use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Syntax;
use Bjnstnkvc\Mjml\Converter\Translation\Enums\Check;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Condition;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Loop;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Otherwise;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Output;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Reference;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Role;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Scope;
use Illuminate\Support\Str;

readonly class Percent implements Syntax
{
    /**
     * Name of the template language.
     */
    public function name(): string
    {
        return 'Percent';
    }

    /**
     * Pattern that finds each expression, with its delimiters.
     */
    public function pattern(): string
    {
        return '~\{%.*?%}|\{\{.*?}}~s';
    }

    /**
     * Part an expression has in a block.
     */
    public function role(string $expression): Role
    {
        $word = Str::match('~^\{%\s*(\w+)~', $expression);

        return match (true) {
            in_array($word, ['if', 'for'], true) => Role::opens($word),
            $word === 'else' => Role::continues(),
            Str::startsWith($word, 'end') => Role::closes(Str::after($word, 'end')),
            default => Role::standsAlone(),
        };
    }

    /**
     * Translate an expression, unless it is not supported.
     */
    public function translate(string $expression, Scope $scope): ?Statement
    {
        $words = Str::of($expression)->trim('{%} ')->explode(' ')->all();

        if (Str::startsWith($expression, '{{')) {
            $value = self::value($words[0], $scope);

            return $value instanceof Reference ? new Output($value) : null;
        }

        $value = self::value((string) end($words), $scope);

        return match (true) {
            $words[0] === 'else' => new Otherwise,
            ! $value instanceof Reference => null,
            $words[0] === 'if' => Condition::when(Check::Truthy, $value, $scope),
            $words[0] === 'for' => Loop::over($value, $scope, $words[1] ?? null),
            default => null,
        };
    }

    /**
     * Find the value a path leads to.
     */
    private static function value(string $path, Scope $scope): ?Reference
    {
        $keys = explode('.', $path);

        return $scope->find($keys[0])?->get(...array_slice($keys, 1));
    }
}
