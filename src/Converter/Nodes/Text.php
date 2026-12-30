<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Nodes;

use Bjnstnkvc\Mjml\Converter\Contracts\Node;

readonly class Text extends Node
{
    /**
     * Create a new text instance.
     *
     * @param  string  $text  Text as written, without the spaces around it.
     * @param  int  $line  Line of the file it starts on.
     */
    public function __construct(public string $text, int $line)
    {
        parent::__construct($line);
    }
}
