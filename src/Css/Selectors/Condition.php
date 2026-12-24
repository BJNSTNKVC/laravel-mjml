<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Css\Selectors;

use DOMElement;

interface Condition
{
    /**
     * Whether an element meets the condition.
     */
    public function matches(DOMElement $node, Matcher $matcher): bool;
}
