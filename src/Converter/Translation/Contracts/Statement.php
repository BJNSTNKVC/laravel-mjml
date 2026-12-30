<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Contracts;

abstract readonly class Statement
{
    /**
     * Write the statement in Blade.
     */
    abstract public function toBlade(): string;

    /**
     * Names of the variables a view needs for it.
     *
     * @return list<string>
     */
    public function variables(): array
    {
        return [];
    }

    /**
     * Whether contents of a block come after it.
     */
    public function opens(): bool
    {
        return false;
    }

    /**
     * Whether contents of a block come before it.
     */
    public function closes(): bool
    {
        return false;
    }

    /**
     * Whether Blade reads it as a directive.
     */
    public function isDirective(): bool
    {
        return $this->opens() || $this->closes();
    }
}
