<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Enums;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Operand;

enum Check: string
{
    case Truthy = 'isTruthy';
    case Falsy = 'isFalsy';
    case Present = 'isPresent';
    case Missing = 'isMissing';

    /**
     * Write the check of a value in PHP.
     */
    public function php(Operand $value): string
    {
        if (! $value->isBoolean()) {
            return "Value::{$this->value}({$value->optional()})";
        }

        return match ($this) {
            self::Truthy, self::Present => $value->optional(),
            self::Falsy, self::Missing => "! {$value->part(isOptional: true)}",
        };
    }
}
