<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter;

use Bjnstnkvc\Mjml\Converter\Contracts\Node;
use Bjnstnkvc\Mjml\Converter\Nodes\Element;
use Bjnstnkvc\Mjml\Exceptions\InvalidMjml;
use Bjnstnkvc\Mjml\Validation\Problem;
use Illuminate\Support\Collection;

readonly class Document
{
    /**
     * Create a new document instance.
     *
     * @param  list<Node>  $nodes  Nodes that are in no other one.
     * @param  array<int, Problem>  $problems  Mistakes the file can be read with.
     */
    public function __construct(
        public array $nodes,
        public array $problems = [],
    ) {
        //
    }

    /**
     * Element that holds the whole email.
     */
    public function email(): Element
    {
        $elements = Collection::make($this->nodes)->whereInstanceOf(Element::class);
        $email = $elements->first();

        if ($email?->tag !== 'mjml' || $elements->count() > 1) {
            throw InvalidMjml::withoutEmail();
        }

        return $email;
    }

    /**
     * Copy the document with other nodes.
     *
     * @param  list<Node>  $nodes
     */
    public function withNodes(array $nodes): self
    {
        return new self($nodes, $this->problems);
    }

    /**
     * Copy the document without the tags of Blade components.
     */
    public function withoutBlade(): self
    {
        return $this->withNodes(self::strip($this->nodes));
    }

    /**
     * Whether the file holds parts of an email without <mjml>.
     */
    public function isPartial(): bool
    {
        return Collection::make($this->nodes)
            ->whereInstanceOf(Element::class)
            ->doesntContain(fn (Element $element): bool => $element->tag === 'mjml');
    }

    /**
     * Put what is inside Blade components in their place.
     *
     * @param  list<Node>  $nodes
     * @return list<Node>
     */
    private static function strip(array $nodes): array
    {
        $stripped = Collection::make($nodes)->flatMap(function (Node $node): array {
            if (! $node instanceof Element) {
                return [$node];
            }

            $children = self::strip($node->children);

            return $node->isBlade() ? $children : [$node->withChildren($children)];
        });

        return array_values($stripped->all());
    }
}
