<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Validation\Enums;

enum ValidationLevel: string
{
    case Strict = 'strict';
    case Soft = 'soft';
    case Skip = 'skip';

    /**
     * Whether invalid markup stops the email.
     */
    public function isStrict(): bool
    {
        return $this === self::Strict;
    }

    /**
     * Whether invalid markup is only logged.
     */
    public function isSoft(): bool
    {
        return $this === self::Soft;
    }

    /**
     * Whether emails go unchecked.
     */
    public function isSkip(): bool
    {
        return $this === self::Skip;
    }
}
