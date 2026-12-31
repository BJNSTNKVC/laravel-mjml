<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Statements;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Block;
use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Operand;
use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Statement;
use Bjnstnkvc\Mjml\Converter\Translation\Enums\Check;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Scope;
use Illuminate\Support\Collection;
use Override;

readonly class Condition extends Block
{
    /**
     * Create a new condition instance.
     *
     * @param  string  $php  Condition in PHP.
     * @param  list<string>  $variables  Names of the variables in it.
     * @param  Scope  $scope  Scope of what is inside it.
     * @param  list<Assignment>  $defaults  Assignments that run before it.
     */
    public function __construct(
        public string $php,
        private array $variables,
        Scope $scope,
        private array $defaults = [],
    ) {
        parent::__construct($scope);
    }

    /**
     * Create the condition that a value passes a check.
     */
    public static function when(Check $check, Operand $value, Scope $scope): self
    {
        return new self($check->php($value), $value->variables, $scope);
    }

    /**
     * Create the condition that a value counts as true.
     *
     * @param  Check  $check  Check that tells whether it does.
     */
    public static function that(Operand $value, Scope $scope, Check $check = Check::Truthy): self
    {
        return new self($value->condition($check), $value->variables, $scope);
    }

    /**
     * Write the statement in Blade.
     */
    public function toBlade(): string
    {
        $defaults = Collection::make($this->defaults)->map(fn (Assignment $default): string => $default->toBlade());

        return "{$defaults->implode('')}@if({$this->php})";
    }

    /**
     * Names of the variables a view needs for it.
     *
     * @return list<string>
     */
    #[Override]
    public function variables(): array
    {
        $variables = Collection::make($this->defaults)->flatMap(fn (Assignment $default): array => $default->variables());

        return [...$variables, ...$this->variables];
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

    /**
     * Copy the condition with assignments that run before it.
     *
     * @param  list<Assignment>  $defaults
     */
    public function withDefaults(array $defaults): self
    {
        return new self($this->php, $this->variables, $this->scope, $defaults);
    }
}
