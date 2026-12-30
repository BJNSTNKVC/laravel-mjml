<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Enums;

use Bjnstnkvc\Mjml\Converter\Translation\Values\Reference;

enum Check: string
{
    case Truthy = 'isTruthy';
    case Falsy = 'isFalsy';
    case Present = 'isPresent';
    case Missing = 'isMissing';

    /**
     * Write PHP that checks a value, with or without its variable.
     */
    public function php(Reference $value): string
    {
        if (! $value->isBoolean) {
            return "Value::{$this->value}({$value->optional()})";
        }

        return match ($this) {
            self::Truthy, self::Present => $value->php(),
            self::Falsy, self::Missing => "! {$value->php()}",
        };
    }
}
