<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Nodes;

use Bjnstnkvc\Mjml\Converter\Contracts\Node;
use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Statement;

readonly class Directive extends Node
{
    /**
     * Create a new directive instance.
     *
     * @param  Statement  $statement  Statement that starts or ends a block.
     * @param  int  $line  Line of the file it starts on.
     */
    public function __construct(public Statement $statement, int $line)
    {
        parent::__construct($line);
    }
}
