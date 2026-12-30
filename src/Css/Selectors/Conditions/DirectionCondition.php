<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Css\Selectors\Conditions;

use Bjnstnkvc\Mjml\Css\Selectors\Contracts\Condition;
use Bjnstnkvc\Mjml\Css\Selectors\Enums\Combinator;
use Bjnstnkvc\Mjml\Css\Selectors\Matcher;
use Bjnstnkvc\Mjml\Enums\Direction;
use DOMElement;
use Illuminate\Support\Str;

class DirectionCondition implements Condition
{
    /**
     * Create a new condition.
     *
     * @param  Direction  $direction  Direction that counts.
     */
    public function __construct(public readonly Direction $direction)
    {
        //
    }

    /**
     * Whether the text of an element goes in the direction.
     */
    public function matches(DOMElement $node, Matcher $matcher): bool
    {
        foreach ([$node, ...Combinator::Descendant->before($node)] as $element) {
            $value = Str::lower($element->getAttribute('dir'));

            if ($value === 'auto') {
                return false;
            }

            $direction = Direction::tryFrom($value);

            if ($direction !== null) {
                return $direction === $this->direction;
            }
        }

        return $this->direction->isLeftToRight();
    }
}
