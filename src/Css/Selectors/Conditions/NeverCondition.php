<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Css\Selectors\Conditions;

use Bjnstnkvc\Mjml\Css\Selectors\Contracts\Condition;
use Bjnstnkvc\Mjml\Css\Selectors\Matcher;
use DOMElement;

class NeverCondition implements Condition
{
    /**
     * Whether an element meets it, which none does.
     */
    public function matches(DOMElement $node, Matcher $matcher): bool
    {
        return false;
    }
}
