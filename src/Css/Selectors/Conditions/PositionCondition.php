<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Css\Selectors\Conditions;

use Bjnstnkvc\Mjml\Css\Selectors\Contracts\Condition;
use Bjnstnkvc\Mjml\Css\Selectors\Matcher;
use Bjnstnkvc\Mjml\Css\Selectors\Selector;
use Bjnstnkvc\Mjml\Css\Selectors\Series;
use DOMElement;

class PositionCondition implements Condition
{
    /**
     * Create a new condition.
     *
     * @param  Series  $series  Positions that count.
     * @param  bool  $fromEnd  Whether to count from the last element.
     * @param  bool  $ofType  Whether to only count elements with the same tag.
     * @param  array<int, Selector>|null  $selectors  Selectors of the elements to count.
     */
    public function __construct(
        public readonly Series $series,
        public readonly bool $fromEnd = false,
        public readonly bool $ofType = false,
        public readonly ?array $selectors = null,
    ) {
        //
    }

    /**
     * Whether an element is at one of the positions.
     */
    public function matches(DOMElement $node, Matcher $matcher): bool
    {
        if (! $this->counts($node, $node, $matcher)) {
            return false;
        }

        $position = 1;
        $sibling = $node;

        while (($sibling = $this->fromEnd ? $sibling->nextElementSibling : $sibling->previousElementSibling) instanceof DOMElement) {
            if ($this->counts($sibling, $node, $matcher)) {
                $position++;
            }
        }

        return $this->series->includes($position);
    }

    /**
     * Whether a sibling counts for the position of an element.
     */
    private function counts(DOMElement $sibling, DOMElement $node, Matcher $matcher): bool
    {
        if ($this->ofType && $sibling->tagName !== $node->tagName) {
            return false;
        }

        return $this->selectors === null || $matcher->matches($sibling, $this->selectors);
    }
}
