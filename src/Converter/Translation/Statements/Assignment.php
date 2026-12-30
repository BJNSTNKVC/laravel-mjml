<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Statements;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Operand;
use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Statement;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Scope;
use Override;

readonly class Assignment extends Statement
{
    /**
     * Create a new assignment instance.
     *
     * @param  string  $name  Name the file gives the value.
     * @param  string  $variable  Variable that holds it in the view.
     * @param  Operand  $value  Value to assign.
     * @param  Scope  $scope  Scope of what comes after it.
     */
    private function __construct(
        public string $name,
        private string $variable,
        private Operand $value,
        public Scope $scope,
    ) {
        //
    }

    /**
     * Assign a value to a name, if it is allowed.
     */
    public static function to(string $name, Operand $value, Scope $scope): ?self
    {
        $after = $scope->assign($name, $value->kind);
        $variable = $after?->named($name)?->name();

        return $after instanceof Scope && $variable !== null ? new self($name, $variable, $value, $after) : null;
    }

    /**
     * Write the statement in Blade.
     */
    public function toBlade(): string
    {
        return "@php(\${$this->variable} = {$this->value->php()})";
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
     * Whether Blade reads it as a directive.
     */
    #[Override]
    public function isDirective(): bool
    {
        return true;
    }
}
