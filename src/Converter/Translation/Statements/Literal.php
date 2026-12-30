<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Statements;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Statement;
use Bjnstnkvc\Mjml\Converter\Writing\Escaper;

readonly class Literal extends Statement
{
    /**
     * Create a new literal instance.
     *
     * @param  string  $text  Text that readers see.
     */
    public function __construct(public string $text)
    {
        //
    }

    /**
     * Write the statement in Blade.
     */
    public function toBlade(): string
    {
        return Escaper::text($this->text);
    }
}
