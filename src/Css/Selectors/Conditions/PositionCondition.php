<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Css\Selectors\Conditions;

use Bjnstnkvc\Mjml\Css\Selectors\Condition;
use Bjnstnkvc\Mjml\Css\Selectors\Matcher;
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
     */
    public function __construct(
        public readonly Series $series,
        public readonly bool $fromEnd = false,
        public readonly bool $ofType = false,
    ) {
        //
    }

    /**
     * Whether an element is at one of the positions.
     */
    public function matches(DOMElement $node, Matcher $matcher): bool
    {
        $position = 1;
        $sibling = $node;

        while (($sibling = $this->fromEnd ? $sibling->nextElementSibling : $sibling->previousElementSibling) instanceof DOMElement) {
            if (! $this->ofType || $sibling->tagName === $node->tagName) {
                $position++;
            }
        }

        return $this->series->includes($position);
    }
}
