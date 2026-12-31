<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Syntaxes;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Statement;
use Bjnstnkvc\Mjml\Converter\Translation\Contracts\TagSyntax;
use Bjnstnkvc\Mjml\Converter\Translation\Enums\Check;
use Bjnstnkvc\Mjml\Converter\Translation\Enums\Reach;
use Bjnstnkvc\Mjml\Converter\Translation\Expressions\NunjucksExpression;
use Bjnstnkvc\Mjml\Converter\Translation\Expressions\Tokens;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Loop;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Role;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Scope;
use Bjnstnkvc\Mjml\Exceptions\UnsupportedExpression;
use Illuminate\Support\Str;
use Override;

readonly class Nunjucks extends TagSyntax
{
    /**
     * Tags that wait for a value, by those that don't.
     */
    private const array WAITING = ['for' => 'async(?:Each|All)', 'endfor' => 'end(?:each|all)', 'if' => 'ifAsync'];

    /**
     * Create a new syntax instance.
     */
    public function __construct()
    {
        parent::__construct(
            verbatim: ['raw', 'verbatim'],
            branches: ['elif', 'elseif'],
            spaces: ['-' => '(?:\s|\xC2\xA0)'],
            blocks: ['block', 'call', 'filter', 'macro', 'switch'],
            check: Check::Something,
        );
    }

    /**
     * Name of the template language.
     */
    public function name(): string
    {
        return 'Nunjucks';
    }

    /**
     * Part an expression has in a block.
     */
    #[Override]
    public function role(string $expression): Role
    {
        return parent::role(self::synchronous($expression));
    }

    /**
     * Translate an expression, unless it is not supported.
     */
    #[Override]
    public function translate(string $expression, Scope $scope): ?Statement
    {
        return parent::translate(self::synchronous($expression), $scope);
    }

    /**
     * Create the reader of an expression.
     */
    protected function expression(Tokens $tokens, Scope $scope): NunjucksExpression
    {
        return new NunjucksExpression($tokens, $scope);
    }

    /**
     * Read the names and list of a loop.
     *
     * @throws UnsupportedExpression
     */
    protected function loop(Tokens $tokens, Scope $scope): Loop
    {
        $item = $tokens->takeName();
        $key = null;

        if ($tokens->skip(',')) {
            [$key, $item] = [$item, $tokens->takeName()];
        }

        $tokens->expect('in');

        // With two names, Nunjucks goes through the keys and values of a dictionary, but
        // takes both names out of each item when it gets a list. Blade only does the
        // former, so a list that is written in the tag itself can't be converted.
        if ($key !== null && $tokens->follow('[')) {
            throw new UnsupportedExpression;
        }

        $list = $this->expression($tokens, $scope)->value();

        $tokens->finish();

        return Loop::over($list, $scope, $item, $key, reach: Reach::Loop);
    }

    /**
     * Read an expression that prints a value.
     *
     * @throws UnsupportedExpression
     */
    protected function output(Tokens $tokens, Scope $scope): Statement
    {
        $output = $this->expression($tokens, $scope)->output();

        $tokens->finish();

        return $output;
    }

    /**
     * Write a tag as one that doesn't wait.
     */
    private static function synchronous(string $expression): string
    {
        foreach (self::WAITING as $tag => $pattern) {
            $expression = Str::replaceMatches("~^(\s*\{%-?\s*){$pattern}\b~", "\${1}{$tag}", $expression) ?? $expression;
        }

        return $expression;
    }
}
