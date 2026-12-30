<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Statements;

use Bjnstnkvc\Mjml\Converter\Escaper;
use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Statement;
use Override;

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

    #[Override]
    public function toBlade(): string
    {
        return Escaper::text($this->text);
    }
}
