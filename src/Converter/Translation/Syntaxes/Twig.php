<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Syntaxes;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Statement;
use Bjnstnkvc\Mjml\Converter\Translation\Contracts\TagSyntax;
use Bjnstnkvc\Mjml\Converter\Translation\Enums\Reach;
use Bjnstnkvc\Mjml\Converter\Translation\Expressions\Tokens;
use Bjnstnkvc\Mjml\Converter\Translation\Expressions\TwigExpression;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Loop;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Formula;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Scope;
use Bjnstnkvc\Mjml\Exceptions\UnsupportedExpression;
use Illuminate\Support\Str;
use Override;

readonly class Twig extends TagSyntax
{
    /**
     * Create a new syntax instance.
     */
    public function __construct()
    {
        parent::__construct(
            verbatim: ['verbatim'],
            branches: ['elseif'],
            spaces: ['-' => '[\s\0]', '~' => '[ \t\0\x0B]'],
            blocks: ['apply', 'autoescape', 'block', 'cache', 'embed', 'guard', 'macro', 'sandbox', 'trans', 'with'],
        );
    }

    /**
     * Name of the template language.
     */
    public function name(): string
    {
        return 'Twig';
    }

    /**
     * Create the reader of an expression.
     */
    protected function expression(Tokens $tokens, Scope $scope): TwigExpression
    {
        return new TwigExpression($tokens, $scope);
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

        $list = $this->expression($tokens, $scope)->value();

        $tokens->finish();

        $items = $list instanceof Formula ? $list->collection ?? $list : $list;

        return Loop::over($items, $scope, $item, $key, reach: Reach::Email);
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
     * Whether a tag has contents and an end.
     */
    #[Override]
    protected function opens(string $tag, string $body): bool
    {
        $isShortBlock = Str::isMatch('~^block\s+\w+\s+\S~', $body);

        return ! $isShortBlock && parent::opens($tag, $body);
    }
}
