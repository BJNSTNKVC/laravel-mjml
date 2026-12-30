<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Css\Selectors\Conditions;

use Bjnstnkvc\Mjml\Css\Selectors\Contracts\Condition;
use Bjnstnkvc\Mjml\Css\Selectors\Matcher;
use Bjnstnkvc\Mjml\Css\Selectors\Selector;
use DOMElement;

class SelectorCondition implements Condition
{
    /**
     * Create a new condition.
     *
     * @param  array<int, Selector>  $selectors  Selectors to match the element with.
     * @param  bool  $negated  Whether none of them may match.
     */
    public function __construct(
        public readonly array $selectors,
        public readonly bool $negated = false,
    ) {
        //
    }

    /**
     * Whether any of the selectors matches an element, or none.
     */
    public function matches(DOMElement $node, Matcher $matcher): bool
    {
        return $matcher->matches($node, $this->selectors) !== $this->negated;
    }
}
