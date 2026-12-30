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
        return $this->isHtml && ! $this->isBoolean() ? "{!! {$this->php()} !!}" : "{{ {$this->php()} }}";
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
        $php = $this->value->php();

        return $this->isBoolean() ? "{$php} ? 'true' : 'false'" : $php;
    }

    /**
     * Write the printed text in PHP, with brackets where needed.
     */
    public function part(): string
    {
        return $this->isBoolean() ? "({$this->php()})" : $this->value->part();
    }
}
