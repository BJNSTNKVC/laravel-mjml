<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Contracts;

use Bjnstnkvc\Mjml\Converter\Translation\Values\Scope;
use Override;

abstract readonly class Block extends Statement
{
    /**
     * Create a new block instance.
     *
     * @param  Scope  $scope  Scope of what is inside it.
     */
    public function __construct(public Scope $scope)
    {
        //
    }

    /**
     * Whether contents of a block come after it.
     */
    #[Override]
    public function opensBlock(): bool
    {
        return true;
    }

    /**
     * Statements for all parts of the block, when they fit.
     *
     * @param  list<Statement|null>  $others  Those that start its other parts.
     * @return list<Statement>|null
     */
    abstract public function complete(array $others): ?array;
}
