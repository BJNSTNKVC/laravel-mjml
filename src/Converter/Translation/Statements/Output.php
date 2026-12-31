<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Statements;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Operand;
use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Statement;
use Override;

readonly class Output extends Statement
{
    /**
     * Create a new output instance.
     *
     * @param  Operand  $value  Value to print.
     * @param  bool  $isHtml  Whether it is printed without escaping.
     */
    public function __construct(
        private Operand $value,
        public bool $isHtml = false,
    ) {
        //
    }

    /**
     * Write the statement in Blade.
     */
    public function toBlade(): string
    {
        // Blade joins HTML in an attribute of a component with what is next to it, but
        // doesn't put brackets around it. A choice or sum would take the texts on
        // both sides along without them, or not even be valid PHP any longer.
        return $this->isHtml && ! $this->isBoolean() ? "{!! {$this->part()} !!}" : "{{ {$this->php()} }}";
    }

    /**
     * Names of the variables a view needs for it.
     *
     * @return list<string>
     */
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
        return $this->value->isBoolean();
    }

    /**
     * Write the printed text in PHP.
     */
    public function php(): string
    {
        return $this->isBoolean() ? "{$this->value->part()} ? 'true' : 'false'" : $this->value->php();
    }

    /**
     * Write the printed text in PHP, with brackets where needed.
     */
    public function part(): string
    {
        return $this->isBoolean() ? "({$this->php()})" : $this->value->part();
    }
}
