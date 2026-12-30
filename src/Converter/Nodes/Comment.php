<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Nodes;

use Bjnstnkvc\Mjml\Converter\Contracts\Node;

readonly class Comment extends Node
{
    /**
     * Create a new comment instance.
     *
     * @param  string  $text  Text between the marks of the comment.
     * @param  int  $line  Line of the file it starts on.
     */
    public function __construct(public string $text, int $line)
    {
        parent::__construct($line);
    }
}
