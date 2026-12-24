<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Css\Selectors\Conditions;

use Bjnstnkvc\Mjml\Css\Selectors\Combinator;
use Bjnstnkvc\Mjml\Css\Selectors\Condition;
use Bjnstnkvc\Mjml\Css\Selectors\Matcher;
use Bjnstnkvc\Mjml\Css\Selectors\Operator;
use DOMElement;

class LanguageCondition implements Condition
{
    /**
     * Create a new condition.
     *
     * @param  array<int, string>  $languages  Languages that count, in lower case.
     */
    public function __construct(public readonly array $languages)
    {
        //
    }

    /**
     * Whether an element is in one of the languages.
     */
    public function matches(DOMElement $node, Matcher $matcher): bool
    {
        foreach ([$node, ...Combinator::Descendant->before($node)] as $element) {
            if ($element->hasAttribute('lang')) {
                return $this->includes(strtolower($element->getAttribute('lang')));
            }
        }

        return false;
    }

    /**
     * Whether a language is one of those that count.
     */
    private function includes(string $actual): bool
    {
        foreach ($this->languages as $language) {
            if (Operator::StartsWithWord->compares($actual, $language)) {
                return true;
            }
        }

        return false;
    }
}
