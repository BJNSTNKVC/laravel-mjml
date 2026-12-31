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
    case Something = 'isSomething';
    case Nothing = 'isNothing';

    /**
     * Write the check of a value in PHP.
     */
    public function php(Operand $value): string
    {
        if (! $value->isBoolean()) {
            return "Value::{$this->value}({$value->optional()})";
        }

        return match ($this) {
            self::Truthy, self::Present, self::Something => $value->optional(),
            self::Falsy, self::Missing, self::Nothing => "! {$value->part(isOptional: true)}",
        };
    }

    /**
     * Check that passes when this one does not.
     */
    public function opposite(): self
    {
        return match ($this) {
            self::Truthy => self::Falsy,
            self::Falsy => self::Truthy,
            self::Present => self::Missing,
            self::Missing => self::Present,
            self::Something => self::Nothing,
            self::Nothing => self::Something,
        };
    }
}
