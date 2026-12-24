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
     * @param  bool  $ignoresCase  Whether upper and lower case are alike.
     */
    public function __construct(
        public readonly string $name,
        public readonly ?Operator $operator = null,
        public readonly string $value = '',
        public readonly bool $ignoresCase = false,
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

        if (! $this->operator instanceof Operator) {
            return true;
        }

        $value = $node->getAttribute($this->name);

        return $this->ignoresCase
            ? $this->operator->compares(strtolower($value), strtolower($this->value))
            : $this->operator->compares($value, $this->value);
    }
}
