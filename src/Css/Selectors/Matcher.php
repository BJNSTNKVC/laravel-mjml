<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Css\Selectors;

use Bjnstnkvc\Mjml\Css\Selectors\Enums\Combinator;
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
     * Elements each relative selector starts from, by object ID.
     *
     * @var WeakMap<Selector, array<int, true>>
     */
    private WeakMap $holders;

    /**
     * Create a new matcher.
     *
     * @param  list<DOMElement>  $nodes  Elements of the document, in order.
     */
    public function __construct(private readonly array $nodes)
    {
        $this->matches = new WeakMap;
        $this->holders = new WeakMap;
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
     * Whether any of the relative selectors starts from an element.
     *
     * @param  array<int, Selector>  $selectors
     */
    public function matchesFrom(DOMElement $node, array $selectors): bool
    {
        $id = spl_object_id($node);

        foreach ($selectors as $selector) {
            $this->holders[$selector] ??= $this->findHolders($selector);

            if (isset($this->holders[$selector][$id])) {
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
     * Find the elements a relative selector starts from.
     *
     * @return array<int, true>
     */
    private function findHolders(Selector $selector): array
    {
        $holders = null;

        foreach (array_reverse($selector->compounds) as $compound) {
            $found = [];

            foreach ($this->nodes as $node) {
                if ($holders !== null && ! isset($holders[spl_object_id($node)])) {
                    continue;
                }

                if (! $compound->matches($node, $this)) {
                    continue;
                }

                foreach ($compound->combinator->before($node) as $candidate) {
                    $found[spl_object_id($candidate)] = true;
                }
            }

            $holders = $found;
        }

        return $holders;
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
