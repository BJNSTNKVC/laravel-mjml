<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Block;
use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Statement;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Condition;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Loop;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Otherwise;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Scope;
use Illuminate\Support\Arr;

class Branches
{
    /**
     * Scopes at the end of the parts so far.
     *
     * @var list<Scope>
     */
    private array $ends = [];

    /**
     * Create a new branches instance.
     *
     * @param  Scope  $before  Scope around the block.
     * @param  list<Statement>  $statements  Statements of the block, unless it is not supported.
     */
    public function __construct(
        private readonly Scope $before,
        private readonly array $statements,
    ) {
        //
    }

    /**
     * Scope of the first part.
     */
    public function first(): Scope
    {
        $block = Arr::first($this->statements);

        return $block instanceof Block ? $block->scope : $this->before->unknown();
    }

    /**
     * End a part and get the scope of the next.
     */
    public function next(Scope $end): Scope
    {
        $this->ends[] = $end;

        return match (true) {
            $this->statements === [] => $this->before->unknown(),
            $this->isConditional() => $this->before,
            default => $this->loop()?->otherwise($this->before) ?? $this->before->nested(),
        };
    }

    /**
     * End the last part and get the scope after it.
     */
    public function finish(Scope $end): Scope
    {
        $this->ends[] = $end;

        return $this->isConditional()
            ? $this->before->join($this->outcomes())
            : $this->loop()?->after($this->before, $this->ends) ?? $this->before;
    }

    /**
     * Names assigned in a loop that end with it.
     *
     * @return list<string>
     */
    public function own(): array
    {
        return $this->loop()?->own($this->before, $this->ends) ?? [];
    }

    /**
     * Condition of the block, with the assignments it needs.
     */
    public function condition(): ?Condition
    {
        $condition = Arr::first($this->statements);

        return $condition instanceof Condition && $this->isConditional()
            ? $condition->withDefaults($this->before->defaults($this->outcomes()))
            : null;
    }

    /**
     * Loop that starts the block.
     */
    private function loop(): ?Loop
    {
        $block = Arr::first($this->statements);

        return $block instanceof Loop ? $block : null;
    }

    /**
     * Whether the parts share the scope around the block.
     */
    private function isConditional(): bool
    {
        $block = Arr::first($this->statements);

        return $block instanceof Condition && $block->scope === $this->before;
    }

    /**
     * Scopes that the block can end with.
     *
     * @return non-empty-list<Scope>
     */
    private function outcomes(): array
    {
        $last = $this->statements[count($this->statements) - 2] ?? null;
        $alwaysRuns = $last instanceof Otherwise && $last->isFinal();

        return $alwaysRuns && $this->ends !== [] ? $this->ends : [...$this->ends, $this->before];
    }
}
