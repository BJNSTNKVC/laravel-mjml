<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Syntaxes;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Statement;
use Bjnstnkvc\Mjml\Converter\Translation\Contracts\TagSyntax;
use Bjnstnkvc\Mjml\Converter\Translation\Expressions\JinjaExpression;
use Bjnstnkvc\Mjml\Converter\Translation\Expressions\Tokens;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Literal;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Loop;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Output;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Formula;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Scope;
use Bjnstnkvc\Mjml\Exceptions\UnsupportedExpression;
use Illuminate\Support\Str;

readonly class Jinja extends TagSyntax
{
    /**
     * Create a new syntax instance.
     */
    public function __construct()
    {
        parent::__construct(
            verbatim: ['raw'],
            branches: ['elif'],
            spaces: ['-' => '(?:\s|\xC2\xA0)', '+' => ''],
            blocks: ['autoescape', 'block', 'call', 'filter', 'macro', 'trans', 'with'],
        );
    }

    /**
     * Name of the template language.
     */
    public function name(): string
    {
        return 'Jinja';
    }

    /**
     * Create the reader of an expression.
     */
    protected function expression(Tokens $tokens, Scope $scope): JinjaExpression
    {
        return new JinjaExpression($tokens, $scope);
    }

    /**
     * Read the names, list and condition of a loop.
     *
     * @throws UnsupportedExpression
     */
    protected function loop(Tokens $tokens, Scope $scope): Loop
    {
        $expression = $this->expression($tokens, $scope);

        $item = $tokens->takeName();
        $key = null;

        if ($tokens->skip(',')) {
            [$key, $item] = [$item, $tokens->takeName()];
        }

        $tokens->expect('in');

        $list = $key === null ? $expression->either() : $expression->pairs();
        $loop = Loop::over($list, $scope, $item, $key, mayTakeKeys: $key === null);

        if ($tokens->skip('if')) {
            $loop = $loop->filter($this->condition($tokens, $loop->scope->withoutLoops()));
        }

        $tokens->finish();

        return $loop;
    }

    /**
     * Read an expression that prints a value.
     *
     * @throws UnsupportedExpression
     */
    protected function output(Tokens $tokens, Scope $scope): Statement
    {
        $isHtml = $tokens->drop('|', 'safe');
        $isEscaped = ! $isHtml && ($tokens->drop('|', 'e') || $tokens->drop('|', 'escape'));

        $expression = $this->expression($tokens, $scope);
        $value = $isHtml || $isEscaped ? $expression->filtered() : $expression->value();

        $tokens->finish();

        if ($value->isUnprintable()) {
            throw new UnsupportedExpression;
        }

        $text = $value instanceof Formula ? $value->text : null;
        $isPlain = $text !== null && ! Str::isMatch('~[<>&"\']~', $text);

        return $isPlain ? new Literal($text) : new Output($value, $isHtml);
    }
}
