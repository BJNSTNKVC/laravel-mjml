<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Css\Selectors\Enums;

use DOMElement;

enum Combinator: string
{
    case Descendant = ' ';
    case Child = '>';
    case NextSibling = '+';
    case LaterSibling = '~';

    /**
     * Candidates for the left side of an element.
     *
     * @return list<DOMElement>
     */
    public function before(DOMElement $node): array
    {
        return match ($this) {
            self::Descendant => self::ancestors($node),
            self::Child => $node->parentNode instanceof DOMElement ? [$node->parentNode] : [],
            self::NextSibling => $node->previousElementSibling instanceof DOMElement ? [$node->previousElementSibling] : [],
            self::LaterSibling => self::siblings($node),
        };
    }

    /**
     * Elements around an element, from the inside out.
     *
     * @return list<DOMElement>
     */
    private static function ancestors(DOMElement $node): array
    {
        $ancestors = [];

        while (($node = $node->parentNode) instanceof DOMElement) {
            $ancestors[] = $node;
        }

        return $ancestors;
    }

    /**
     * Elements before an element, from the closest one on.
     *
     * @return list<DOMElement>
     */
    private static function siblings(DOMElement $node): array
    {
        $siblings = [];

        while (($node = $node->previousElementSibling) instanceof DOMElement) {
            $siblings[] = $node;
        }

        return $siblings;
    }
}
