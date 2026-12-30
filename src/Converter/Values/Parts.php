<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Values;

use Bjnstnkvc\Mjml\Converter\Contracts\Node;

readonly class Parts
{
    /**
     * Create a new parts instance.
     *
     * @param  list<Node>  $body  Nodes that belong where the file is included.
     * @param  list<Node>  $head  Nodes that belong in the head.
     * @param  list<Node>  $styles  Nodes that belong at the end of the head.
     */
    public function __construct(
        public array $body = [],
        public array $head = [],
        public array $styles = [],
    ) {
        //
    }
}
