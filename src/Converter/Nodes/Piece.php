<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Nodes;

use Bjnstnkvc\Mjml\Converter\Contracts\Node;
use Bjnstnkvc\Mjml\Helpers\Html;
use Illuminate\Support\Str;

readonly class Piece extends Node
{
    /**
     * Create a new piece instance.
     *
     * @param  Element|Text  $origin  Node it was cut from.
     * @param  string  $contents  Part of the contents of that node.
     * @param  int|null  $mark  Mark it consists of.
     */
    public function __construct(
        public Element|Text $origin,
        public string $contents,
        public ?int $mark = null,
    ) {
        parent::__construct($origin->line);
    }

    /**
     * Copy the piece with the contents of another behind it.
     */
    public function append(self $piece): self
    {
        return new self($this->origin, $this->contents.$piece->contents);
    }

    /**
     * Create a node, unless there are only spaces.
     */
    public function toNode(): Element|Text|null
    {
        $contents = Str::trim($this->contents, Html::SPACES);

        return match (true) {
            $contents === '' => null,
            $this->origin instanceof Text => new Text($contents, $this->line),
            default => $this->origin->withHtml($contents),
        };
    }
}
