<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Enums;

use Illuminate\Support\Collection;

enum Kind
{
    case Unknown;
    case Boolean;
    case Number;
    case Text;
    case List;
    case Unprintable;

    /**
     * Kind of a value that is one of several.
     */
    public static function common(self ...$kinds): self
    {
        $different = Collection::make($kinds)->unique(strict: true);

        return match (true) {
            $different->count() === 1 => $different->firstOrFail(),
            $different->contains(fn (self $kind): bool => $kind->isUnprintable()) => self::Unprintable,
            default => self::Unknown,
        };
    }

    /**
     * Whether template languages print it in their own way.
     */
    public function isUnprintable(): bool
    {
        return in_array($this, [self::Boolean, self::List, self::Unprintable], true);
    }

    /**
     * Whether it could be a number.
     */
    public function isNumeric(): bool
    {
        return in_array($this, [self::Unknown, self::Number], true);
    }
}
