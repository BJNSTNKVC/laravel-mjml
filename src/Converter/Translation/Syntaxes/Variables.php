<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Syntaxes;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Syntax;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Output;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Reference;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Role;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Scope;
use Bjnstnkvc\Mjml\Converter\Values\Variable;

readonly class Variables implements Syntax
{
    /**
     * Name of the template language.
     */
    public function name(): string
    {
        return 'Variables';
    }

    /**
     * Pattern that finds each expression, with its delimiters.
     */
    public function pattern(): string
    {
        return '~'.Variable::PATTERN.'~i';
    }

    /**
     * Part an expression has in a block.
     */
    public function role(string $expression): Role
    {
        return Role::standalone();
    }

    /**
     * Translate an expression, unless it is not supported.
     */
    public function translate(string $expression, Scope $scope): Output
    {
        $variable = Variable::read($expression);
        $value = Reference::variable($variable->name);

        return new Output($variable->key === '' ? $value : $value->get($variable->key), $variable->isHtml);
    }
}
