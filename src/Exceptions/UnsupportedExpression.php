<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Exceptions;

use RuntimeException;

class UnsupportedExpression extends RuntimeException
{
    /**
     * Create a new exception instance.
     */
    public function __construct()
    {
        parent::__construct('The expression has no counterpart in Blade.');
    }
}
