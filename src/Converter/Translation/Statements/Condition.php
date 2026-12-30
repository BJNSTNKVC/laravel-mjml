<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Statements;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Block;
use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Statement;
use Bjnstnkvc\Mjml\Converter\Translation\Enums\Check;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Reference;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Scope;
use Override;

readonly class Condition extends Block
{
    /**
     * Create a new condition instance.
     *
     * @param  string  $php  PHP that gives true or false.
     * @param  list<string>  $variables  Names of the variables in it.
     * @param  Scope  $scope  Scope of what is inside it.
     */
    public function __construct(
        public string $php,
        private array $variables,
        Scope $scope,
    ) {
        parent::__construct($scope);
    }

    /**
     * Create the condition that a value passes a check.
     */
    public static function when(Check $check, Reference $value, Scope $scope): self
    {
        return new self($check->php($value), $value->variables, $scope);
    }

    /**
     * Write the statement in Blade.
     */
    public function toBlade(): string
    {
        return "@if({$this->php})";
    }

    /**
     * Names of the variables a view needs for it.
     *
     * @return list<string>
     */
    #[Override]
    public function variables(): array
    {
        return $this->variables;
    }

    /**
     * Statements for all parts of the block, when they fit.
     *
     * @param  list<Statement|null>  $others  Those that start its other parts.
     * @return list<Statement>|null
     */
    public function complete(array $others): ?array
    {
        $last = count($others) - 1;

        foreach ($others as $index => $other) {
            if (! $other instanceof Otherwise || ($other->isFinal() && $index !== $last)) {
                return null;
            }
        }

        /** @var list<Otherwise> $others */
        return [$this, ...$others, new End('if')];
    }
}
