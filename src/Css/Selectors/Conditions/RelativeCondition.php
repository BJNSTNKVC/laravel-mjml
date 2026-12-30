<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Css\Selectors\Conditions;

use Bjnstnkvc\Mjml\Css\Selectors\Contracts\Condition;
use Bjnstnkvc\Mjml\Css\Selectors\Matcher;
use Bjnstnkvc\Mjml\Css\Selectors\Selector;
use DOMElement;

class RelativeCondition implements Condition
{
    /**
     * Create a new condition.
     *
     * @param  array<int, Selector>  $selectors  Selectors that start from the element.
     */
    public function __construct(public readonly array $selectors)
    {
        //
    }

    /**
     * Whether any of the selectors matches from an element on.
     */
    public function matches(DOMElement $node, Matcher $matcher): bool
    {
        return $matcher->matchesFrom($node, $this->selectors);
    }
}
