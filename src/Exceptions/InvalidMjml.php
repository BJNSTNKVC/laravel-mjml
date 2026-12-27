<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Exceptions;

use RuntimeException;

class InvalidMjml extends RuntimeException
{
    /**
     * Create an exception for a tag that never ends.
     */
    public static function unfinishedTag(int $line): self
    {
        return new self("The tag on line {$line} never ends. A quote or \">\" is missing there or in a tag before it.");
    }

    /**
     * Create an exception for a file that is too complex.
     */
    public static function unreadable(): self
    {
        return new self('The file is too large or too complex to read.');
    }

    /**
     * Create an exception for a file in another encoding.
     */
    public static function wrongEncoding(): self
    {
        return new self('The file is not saved as UTF-8.');
    }

    /**
     * Create an exception for a file that isn't one email.
     */
    public static function withoutEmail(): self
    {
        return new self('The email is not in a single <mjml> tag.');
    }
}
