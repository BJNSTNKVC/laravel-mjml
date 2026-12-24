<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Css\Selectors\Conditions;

use Bjnstnkvc\Mjml\Css\Selectors\Condition;
use Bjnstnkvc\Mjml\Css\Selectors\Matcher;
use Bjnstnkvc\Mjml\Css\Selectors\Operator;
use DOMElement;

class AttributeCondition implements Condition
{
    /**
     * Create a new condition.
     *
     * @param  string  $name  Name of the attribute, in lower case.
     * @param  Operator|null  $operator  How the value is compared.
     * @param  string  $value  Value to compare it with.
     */
    public function __construct(
        public readonly string $name,
        public readonly ?Operator $operator = null,
        public readonly string $value = '',
    ) {
        //
    }

    /**
     * Whether an element has the attribute with a fitting value.
     */
    public function matches(DOMElement $node, Matcher $matcher): bool
    {
        if (! $node->hasAttribute($this->name)) {
            return false;
        }

        return $this->operator?->compares($node->getAttribute($this->name), $this->value) ?? true;
    }
}
