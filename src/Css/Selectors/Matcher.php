<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Css\Selectors;

use Bjnstnkvc\Mjml\Exceptions\InvalidSelector;
use DOMElement;
use WeakMap;

class Matcher
{
    /**
     * Elements each selector matches, by object ID.
     *
     * @var WeakMap<Selector, array<int, DOMElement>>
     */
    private WeakMap $matches;

    /**
     * Create a new matcher.
     *
     * @param  list<DOMElement>  $nodes  Elements of the document, in order.
     */
    public function __construct(private readonly array $nodes)
    {
        $this->matches = new WeakMap;
    }

    /**
     * Elements a list of selectors matches, in order.
     *
     * @return list<DOMElement>
     */
    public function select(string $selectors): array
    {
        try {
            $parsed = Parser::parse($selectors);
        } catch (InvalidSelector) {
            return [];
        }

        $found = [];

        foreach ($this->nodes as $node) {
            if ($this->matches($node, $parsed)) {
                $found[] = $node;
            }
        }

        return $found;
    }

    /**
     * Whether any of the selectors matches an element.
     *
     * @param  array<int, Selector>  $selectors
     */
    public function matches(DOMElement $node, array $selectors): bool
    {
        $id = spl_object_id($node);

        foreach ($selectors as $selector) {
            $this->matches[$selector] ??= $this->find($selector);

            if (isset($this->matches[$selector][$id])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Find the elements a selector matches.
     *
     * @return array<int, DOMElement>
     */
    private function find(Selector $selector): array
    {
        $previous = null;

        foreach ($selector->compounds as $compound) {
            $found = [];

            foreach ($this->nodes as $node) {
                if (! $compound->matches($node, $this)) {
                    continue;
                }

                if ($previous === null || self::follows($node, $compound->combinator, $previous)) {
                    $found[spl_object_id($node)] = $node;
                }
            }

            $previous = $found;
        }

        return $previous;
    }

    /**
     * Whether an element relates to any of those found before.
     *
     * @param  array<int, DOMElement>  $previous
     */
    private static function follows(DOMElement $node, Combinator $combinator, array $previous): bool
    {
        foreach ($combinator->before($node) as $candidate) {
            if (isset($previous[spl_object_id($candidate)])) {
                return true;
            }
        }

        return false;
    }
}
