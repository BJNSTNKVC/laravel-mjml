<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\View;

use Bjnstnkvc\Mjml\Converter\Contracts\Node;
use Bjnstnkvc\Mjml\Converter\Document;
use Bjnstnkvc\Mjml\Converter\Enums\IncludeType;
use Bjnstnkvc\Mjml\Converter\Nodes\Element;
use Bjnstnkvc\Mjml\Converter\Values\Inclusion;
use Bjnstnkvc\Mjml\Converter\Values\Parts;
use Closure;
use Illuminate\Support\Collection;

class Linker
{
    /**
     * Nodes the includes add to the head.
     *
     * @var list<Node>
     */
    private array $added = [];

    /**
     * Styles the includes add to the end of the head.
     *
     * @var list<Node>
     */
    private array $styles = [];

    /**
     * Create a new linker instance.
     *
     * @param  Closure(Inclusion): Parts  $load  Finds the parts of an included file.
     * @param  bool  $isPartial  Whether the file has no <mjml> around it.
     */
    private function __construct(
        private readonly Closure $load,
        private readonly bool $isPartial,
    ) {
        //
    }

    /**
     * Put the parts of a partial where they belong.
     *
     * @param  Closure(Inclusion): Parts  $load
     */
    public static function partial(Document $document, Closure $load): Parts
    {
        $isPartial = $document->isPartial();
        $linker = new self($load, $isPartial);
        $nodes = $linker->link($isPartial ? $document->nodes : $document->email()->children);

        [$heads, $others] = Collection::make($nodes)
            ->partition(fn (Node $node): bool => self::isElement($node, 'mj-head'));

        $head = [...self::contents($heads), ...$linker->takeAdded(), ...$linker->styles];

        if ($isPartial) {
            return new Parts(array_values($others->all()), $head);
        }

        $bodies = $others->filter(fn (Node $node): bool => self::isElement($node, 'mj-body'));

        return new Parts(self::contents($bodies), $head);
    }

    /**
     * Put the parts of an included file in the tags they need.
     */
    public static function wrap(Inclusion $inclusion, Parts $parts): Parts
    {
        $line = $inclusion->line ?? 1;
        $attributes = $inclusion->isInline ? ['inline' => 'inline'] : [];

        return match ($inclusion->type) {
            IncludeType::Mjml => $parts,
            IncludeType::Html => new Parts([new Element('mj-raw', [], $parts->body, null, $line)]),
            IncludeType::Css => new Parts(styles: [new Element('mj-style', $attributes, $parts->body, null, $line)]),
        };
    }

    /**
     * Put parts in place of the includes among nodes.
     *
     * @param  list<Node>  $nodes
     * @return list<Node>
     */
    private function link(array $nodes): array
    {
        $linked = Collection::make($nodes)->flatMap(fn (Node $node): array => $this->node($node));

        return array_values($linked->all());
    }

    /**
     * Nodes that take the place of one.
     *
     * @return list<Node>
     */
    private function node(Node $node): array
    {
        return match (true) {
            ! $node instanceof Element => [$node],
            $node->tag === 'mj-include' => $this->include($node),
            $node->tag === 'mj-head' => [$this->head($node)],
            default => [$node->withChildren($this->link($node->children))],
        };
    }

    /**
     * Put parts in place of the includes of a head.
     */
    private function head(Element $head): Element
    {
        // MJML only knows the head of a file when it is directly inside of <mjml>. In
        // a partial without one, whatever its includes add to the head goes after
        // all the rest instead, and later defaults and styles win over others.
        if ($this->isPartial) {
            return $head->withChildren($this->link($head->children));
        }

        $children = $this->takeAdded();

        foreach ($head->children as $child) {
            $children = [...$children, ...$this->node($child), ...$this->takeAdded()];
        }

        return $head->withChildren($children);
    }

    /**
     * Nodes that take the place of an include.
     *
     * @return list<Node>
     */
    private function include(Element $element): array
    {
        $inclusion = Inclusion::of($element->attributes, $element->line);
        $parts = self::wrap($inclusion, ($this->load)($inclusion));

        $this->added = [...$this->added, ...$parts->head];
        $this->styles = [...$this->styles, ...$parts->styles];

        return $parts->body;
    }

    /**
     * Take the nodes added to the head so far.
     *
     * @return list<Node>
     */
    private function takeAdded(): array
    {
        $added = $this->added;

        $this->added = [];

        return $added;
    }

    /**
     * Whether a node is an element with a tag.
     */
    private static function isElement(Node $node, string $tag): bool
    {
        return $node instanceof Element && $node->tag === $tag;
    }

    /**
     * Nodes directly inside elements.
     *
     * @param  Collection<int, Node>  $elements
     * @return list<Node>
     */
    private static function contents(Collection $elements): array
    {
        $contents = $elements
            ->whereInstanceOf(Element::class)
            ->flatMap(fn (Element $element): array => $element->children);

        return array_values($contents->all());
    }
}
