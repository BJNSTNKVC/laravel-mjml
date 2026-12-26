<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Css\Selectors;

use Bjnstnkvc\Mjml\Css\Selectors\Conditions\Condition;
use Bjnstnkvc\Mjml\Css\Selectors\Enums\Combinator;
use DOMElement;

class Compound
{
    /**
     * Create a new compound.
     *
     * @param  Combinator  $combinator  How it relates to the compound before it.
     * @param  string  $tag  Name of the tag, in lower case.
     * @param  array<int, Condition>  $conditions  Conditions the element has to meet.
     */
    public function __construct(
        public readonly Combinator $combinator,
        public readonly string $tag,
        public readonly array $conditions,
    ) {
        //
    }

    /**
     * Whether an element has the tag and meets every condition.
     */
    public function matches(DOMElement $node, Matcher $matcher): bool
    {
        if ($this->tag !== '*' && $this->tag !== $node->tagName) {
            return false;
        }

        foreach ($this->conditions as $condition) {
            if (! $condition->matches($node, $matcher)) {
                return false;
            }
        }

        return true;
    }
}
