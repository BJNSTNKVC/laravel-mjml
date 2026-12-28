<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Exceptions;

use InvalidArgumentException;

class TemplateNotFound extends InvalidArgumentException
{
    /**
     * Create a new exception instance.
     */
    public function __construct(string $name)
    {
        parent::__construct("There is no template named {$name}.");
    }
}
