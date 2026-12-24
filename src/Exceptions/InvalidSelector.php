<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Exceptions;

use LogicException;

class InvalidSelector extends LogicException
{
    /**
     * Create a new exception instance.
     *
     * @param  string  $selector  Selector as written.
     */
    public function __construct(public readonly string $selector)
    {
        parent::__construct("The selector \"{$selector}\" is invalid.");
    }
}
