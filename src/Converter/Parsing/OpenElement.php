<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Parsing;

use Bjnstnkvc\Mjml\Converter\Contracts\Node;
use Bjnstnkvc\Mjml\Converter\Nodes\Element;

class OpenElement
{
    /**
     * Nodes directly inside it so far.
     *
     * @var list<Node>
     */
    private array $children = [];

    /**
     * Create a new open element.
     *
     * @param  string  $tag  Name of the tag, in lower case.
     * @param  array<array-key, string>  $attributes  Values as written, by name.
     * @param  int  $line  Line of the file it starts on.
     * @param  string  $html  Contents as written so far.
     */
    public function __construct(
        public readonly string $tag,
        private readonly array $attributes,
        public readonly int $line,
        private string $html = '',
    ) {
        //
    }

    /**
     * Add a node to the contents.
     */
    public function add(Node $node): void
    {
        $this->children[] = $node;
    }

    /**
     * Add HTML to the contents.
     */
    public function write(string $html): void
    {
        $this->html .= $html;
    }

    /**
     * Contents as written so far.
     */
    public function html(): string
    {
        return $this->html;
    }

    /**
     * Create the element with all of its contents.
     */
    public function close(?string $html = null): Element
    {
        return new Element($this->tag, $this->attributes, $this->children, $html, $this->line);
    }
}
