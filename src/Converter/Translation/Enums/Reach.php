<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Enums;

enum Reach
{
    /**
     * Assignments in a loop end with each item.
     */
    case Item;

    /**
     * Assignments of new names end with the loop.
     */
    case Loop;

    /**
     * Assignments go on after the loop.
     */
    case Email;
}
