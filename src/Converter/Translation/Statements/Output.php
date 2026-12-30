<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Statements;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Statement;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Reference;
use Override;

readonly class Output extends Statement
{
    /**
     * Create a new output instance.
     *
     * @param  Reference  $value  Value to print.
     * @param  bool  $isHtml  Whether it is printed without escaping.
     */
    public function __construct(
        private Reference $value,
        public bool $isHtml = false,
    ) {
        //
    }

    #[Override]
    public function toBlade(): string
    {
        return $this->isHtml && ! $this->isBoolean() ? "{!! {$this->php()} !!}" : "{{ {$this->php()} }}";
    }

    #[Override]
    public function variables(): array
    {
        return $this->value->variables;
    }

    /**
     * Whether it prints true or false.
     */
    public function isBoolean(): bool
    {
        return $this->value->isBoolean;
    }

    /**
     * Write PHP that gives the text to print.
     */
    public function php(): string
    {
        $php = $this->value->php();

        return $this->value->isBoolean ? "{$php} ? 'true' : 'false'" : $php;
    }
}
