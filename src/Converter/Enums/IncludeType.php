<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Enums;

enum IncludeType: string
{
    case Mjml = 'mjml';
    case Css = 'css';
    case Html = 'html';

    /**
     * Whether files of this type hold components.
     */
    public function isMjml(): bool
    {
        return $this === self::Mjml;
    }

    /**
     * Whether files of this type hold no components.
     */
    public function isCode(): bool
    {
        return ! $this->isMjml();
    }
}
