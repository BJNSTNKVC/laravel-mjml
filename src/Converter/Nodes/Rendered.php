<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Nodes;

use Bjnstnkvc\Mjml\Converter\Contracts\Node;

readonly class Rendered extends Node
{
    /**
     * Create a new rendered instance.
     *
     * @param  string  $html  Markup to print as it is.
     * @param  int  $line  Line of the file it starts on.
     */
    public function __construct(public string $html, int $line = 1)
    {
        parent::__construct($line);
    }
}
