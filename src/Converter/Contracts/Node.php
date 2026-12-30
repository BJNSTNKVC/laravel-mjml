<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Contracts;

abstract readonly class Node
{
    /**
     * Create a new node instance.
     *
     * @param  int  $line  Line of the file it starts on.
     */
    public function __construct(public int $line)
    {
        //
    }
}
