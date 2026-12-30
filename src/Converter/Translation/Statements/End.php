<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Statements;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Statement;
use Override;

readonly class End extends Statement
{
    /**
     * Create a new end instance.
     *
     * @param  string  $directive  Directive that started the block.
     */
    public function __construct(private string $directive)
    {
        //
    }

    /**
     * Write the statement in Blade.
     */
    public function toBlade(): string
    {
        return "@end{$this->directive}";
    }

    /**
     * Whether contents of a block come before it.
     */
    #[Override]
    public function closesBlock(): bool
    {
        return true;
    }
}
