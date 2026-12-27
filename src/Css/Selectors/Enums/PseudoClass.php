<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Css\Selectors\Enums;

use Bjnstnkvc\Mjml\Css\Selectors\Conditions\Condition;
use Bjnstnkvc\Mjml\Css\Selectors\Matcher;
use DOMElement;
use Illuminate\Support\Str;

enum PseudoClass: string implements Condition
{
    case Root = 'root';
    case Scope = 'scope';
    case Empty = 'empty';
    case Link = 'link';
    case AnyLink = 'any-link';
    case Checked = 'checked';
    case Disabled = 'disabled';
    case Enabled = 'enabled';

    /**
     * Whether an element is in this state.
     */
    public function matches(DOMElement $node, Matcher $matcher): bool
    {
        return match ($this) {
            self::Root, self::Scope => ! $node->parentNode instanceof DOMElement,
            self::Empty => ! $node->hasChildNodes(),
            self::Link, self::AnyLink => in_array($node->tagName, ['a', 'area'], true) && $node->hasAttribute('href'),
            self::Checked => self::isChecked($node),
            self::Disabled => self::isField($node) && self::isDisabled($node),
            self::Enabled => self::isField($node) && ! self::isDisabled($node),
        };
    }

    /**
     * Whether an element can be disabled.
     */
    private static function isField(DOMElement $node): bool
    {
        return in_array($node->tagName, ['button', 'fieldset', 'input', 'optgroup', 'option', 'select', 'textarea'], true);
    }

    /**
     * Whether a field or what it belongs to is disabled.
     */
    private static function isDisabled(DOMElement $node): bool
    {
        if ($node->hasAttribute('disabled')) {
            return true;
        }

        $group = $node->tagName === 'option' ? 'optgroup' : 'fieldset';

        foreach (Combinator::Descendant->before($node) as $ancestor) {
            if ($ancestor->tagName === $group && $ancestor->hasAttribute('disabled')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether a box or an option is checked.
     */
    private static function isChecked(DOMElement $node): bool
    {
        if ($node->tagName === 'option') {
            return $node->hasAttribute('selected');
        }

        $type = Str::lower($node->getAttribute('type'));

        return $node->tagName === 'input' && in_array($type, ['checkbox', 'radio'], true) && $node->hasAttribute('checked');
    }
}
