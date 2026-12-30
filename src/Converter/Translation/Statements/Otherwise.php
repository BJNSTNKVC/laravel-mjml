<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Statements;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Statement;
use Override;

readonly class Otherwise extends Statement
{
    /**
     * Create a new otherwise instance.
     *
     * @param  Condition|null  $condition  Condition for this part of the block.
     * @param  string  $directive  Directive that starts it without one.
     */
    public function __construct(
        public ?Condition $condition = null,
        private string $directive = 'else',
    ) {
        //
    }

    /**
     * Write the statement in Blade.
     */
    public function toBlade(): string
    {
        return $this->condition instanceof Condition ? "@elseif({$this->condition->php})" : "@{$this->directive}";
    }

    /**
     * Names of the variables a view needs for it.
     *
     * @return list<string>
     */
    #[Override]
    public function variables(): array
    {
        return $this->condition?->variables() ?? [];
    }

    /**
     * Whether contents of a block come after it.
     */
    #[Override]
    public function opensBlock(): bool
    {
        return true;
    }

    /**
     * Whether contents of a block come before it.
     */
    #[Override]
    public function closesBlock(): bool
    {
        return true;
    }

    /**
     * Whether no other part can come after it.
     */
    public function isFinal(): bool
    {
        return ! $this->condition instanceof Condition;
    }
}
