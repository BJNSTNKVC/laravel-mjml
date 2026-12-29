<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Exceptions;

use Bjnstnkvc\Mjml\Converter\Values\Inclusion;
use Bjnstnkvc\Mjml\Validation\Location;
use RuntimeException;

class InvalidMjml extends RuntimeException
{
    /**
     * Whether the message has the path of the file.
     */
    private bool $hasPath = false;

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

    /**
     * Create an exception for an include that names no file.
     */
    public static function includeWithoutPath(?int $line): self
    {
        $place = $line === null ? '' : " on line {$line}";

        return new self("The <mj-include>{$place} has no path.");
    }

    /**
     * Create an exception for an include of a missing file.
     */
    public static function missingInclude(Inclusion $inclusion): self
    {
        return new self(self::describe($inclusion).', which does not exist.');
    }

    /**
     * Create an exception for files that include each other.
     */
    public static function circularInclude(Inclusion $inclusion): self
    {
        return new self(self::describe($inclusion).', which includes this file as well.');
    }

    /**
     * Create an exception for an include of an invalid file.
     */
    public static function failedInclude(Inclusion $inclusion): self
    {
        return new self(self::describe($inclusion).', which could not be read.');
    }

    /**
     * Create an exception for a value that isn't text.
     */
    public static function unprintable(string $placeholder): self
    {
        return new self("The value of {$placeholder} is not text, so it can't be shown.");
    }

    /**
     * Same exception, with the path of the file it is about.
     */
    public function in(string $path): self
    {
        if ($this->hasPath) {
            return $this;
        }

        $name = Location::name($path);
        $exception = new self("{$name}: {$this->getMessage()}", previous: $this);
        $exception->hasPath = true;

        return $exception;
    }

    /**
     * Start of a message about an include.
     */
    private static function describe(Inclusion $inclusion): string
    {
        $subject = $inclusion->line === null ? 'The email' : "Line {$inclusion->line}";

        return "{$subject} includes {$inclusion->path}";
    }
}
