<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Contracts;

use Bjnstnkvc\Mjml\Converter\Translation\Values\Role;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Scope;

interface Syntax
{
    /**
     * Name of the template language.
     */
    public function name(): string;

    /**
     * Pattern that finds each expression, with its delimiters.
     *
     * @example ~\{%.*?%}|\{\{.*?}}~s
     */
    public function pattern(): string;

    /**
     * Part an expression has in a block.
     */
    public function role(string $expression): Role;

    /**
     * Translate an expression, unless it is not supported.
     */
    public function translate(string $expression, Scope $scope): ?Statement;
}
