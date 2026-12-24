<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Css\Selectors;

class Selector
{
    /**
     * Create a new selector.
     *
     * @param  non-empty-list<Compound>  $compounds  Compounds it consists of, from left to right.
     */
    public function __construct(public readonly array $compounds)
    {
        //
    }
}
