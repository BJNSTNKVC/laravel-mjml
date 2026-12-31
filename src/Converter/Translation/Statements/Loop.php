<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Statements;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Block;
use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Operand;
use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Statement;
use Bjnstnkvc\Mjml\Converter\Translation\Enums\Kind;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Formula;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Reference;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Scope;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Override;

readonly class Loop extends Block
{
    /**
     * Create a new loop instance.
     *
     * @param  Operand  $list  Values to go through.
     * @param  string  $item  Variable with the current one.
     * @param  string  $key  Variable with its key.
     * @param  Scope  $scope  Scope of what is inside it.
     * @param  bool  $hasKey  Whether anything uses the key.
     * @param  bool  $hasElse  Whether it has a part for an empty list.
     * @param  Condition|null  $condition  Condition that its items have to pass.
     * @param  bool  $mayTakeKeys  Whether it may go through the keys instead.
     * @param  bool  $takesKeys  Whether it goes through the keys instead.
     * @param  list<string>|null  $names  Names that end with it, when its assignments don't.
     */
    private function __construct(
        private Operand $list,
        private string $item,
        private string $key,
        Scope $scope,
        private bool $hasKey,
        private bool $hasElse = false,
        private ?Condition $condition = null,
        private bool $mayTakeKeys = false,
        private bool $takesKeys = false,
        private ?array $names = null,
    ) {
        parent::__construct($scope);
    }

    /**
     * Create a loop through the values of a list.
     *
     * @param  string|null  $item  Name the file gives the current value.
     * @param  string|null  $key  Name the file gives its key.
     * @param  bool  $mayTakeKeys  Whether it may go through the keys instead.
     * @param  bool  $isShared  Whether its assignments go on after it.
     */
    public static function over(
        Operand $list,
        Scope $scope,
        ?string $item = null,
        ?string $key = null,
        bool $mayTakeKeys = false,
        bool $isShared = false,
    ): self {
        $itemVariable = $scope->pick($item ?? self::singular($list));
        $keyVariable = $scope->loop($itemVariable, $itemVariable)->pick($key ?? 'key');

        $names = [];

        if ($item !== null) {
            $names[$item] = Reference::local($itemVariable);
        }

        if ($key !== null) {
            $names[$key] = Reference::local($keyVariable);
        }

        $inside = $scope->loop($itemVariable, $keyVariable, $isShared)->with($names);

        return new self(
            $list,
            $itemVariable,
            $keyVariable,
            $inside,
            $key !== null,
            mayTakeKeys: $mayTakeKeys,
            names: $isShared ? array_keys($names) : null,
        );
    }

    /**
     * Write the statement in Blade.
     */
    public function toBlade(): string
    {
        $directive = $this->directive();
        $item = $this->hasKey ? "\${$this->key} => \${$this->item}" : "\${$this->item}";

        return "@{$directive}({$this->items()->items()} as {$item})";
    }

    /**
     * Names of the variables a view needs for it.
     *
     * @return list<string>
     */
    #[Override]
    public function variables(): array
    {
        return $this->items()->variables;
    }

    /**
     * Statements for all parts of the block, when they fit.
     *
     * @param  list<Statement|null>  $others  Those that start its other parts.
     * @return list<Statement>|null
     */
    public function complete(array $others): ?array
    {
        if ($others === []) {
            return [$this, new End($this->directive())];
        }

        [$other] = $others;

        if (count($others) > 1 || ! $other instanceof Otherwise || $other->condition instanceof Condition) {
            return null;
        }

        $loop = $this->copy(hasElse: true);

        return [$loop, new Otherwise(directive: 'empty'), new End($loop->directive())];
    }

    /**
     * Whether assignments in the loop go on after it.
     */
    public function isShared(): bool
    {
        return $this->names !== null;
    }

    /**
     * Scope of what comes after the loop.
     *
     * @param  list<Scope>  $ends  Scopes at the end of its parts.
     */
    public function after(Scope $before, array $ends): Scope
    {
        if ($this->names === null) {
            return $before;
        }

        $outcomes = Arr::map($ends, fn (Scope $end): Scope => $end->restore($this->names, $before));

        return $before->join([...array_values($outcomes), $before]);
    }

    /**
     * Copy the loop with names that refer to its item.
     */
    public function entered(): self
    {
        return $this->copy(scope: $this->scope->enter(Reference::local($this->item)));
    }

    /**
     * Copy the loop with the items that pass a condition.
     */
    public function filter(Condition $condition): self
    {
        return $this->copy(condition: $condition);
    }

    /**
     * Copy the loop with the keys that its contents use.
     *
     * @param  list<Statement>  $contents
     */
    public function keyed(array $contents): self
    {
        $blade = Collection::make($contents)
            ->map(fn (Statement $statement): string => $statement->toBlade())
            ->push($this->condition->php ?? '')
            ->implode("\n");

        return $this->copy(
            hasKey: $this->hasKey || Str::isMatch("~\\\${$this->key}\b~", $blade),
            takesKeys: $this->mayTakeKeys && $this->looksItselfUp($blade),
        );
    }

    /**
     * Copy the loop with some of it changed.
     */
    private function copy(
        ?Scope $scope = null,
        ?bool $hasKey = null,
        ?bool $hasElse = null,
        ?Condition $condition = null,
        ?bool $takesKeys = null,
    ): self {
        return new self(
            $this->list,
            $this->item,
            $this->key,
            $scope ?? $this->scope,
            $hasKey ?? $this->hasKey,
            $hasElse ?? $this->hasElse,
            $condition ?? $this->condition,
            $this->mayTakeKeys,
            $takesKeys ?? $this->takesKeys,
            $this->names,
        );
    }

    /**
     * What the loop goes through.
     */
    private function items(): Operand
    {
        if (! $this->takesKeys && ! $this->condition instanceof Condition) {
            return $this->list;
        }

        $values = Formula::call('Value::items', Kind::List, $this->list);
        $items = $this->takesKeys ? Formula::method($values, 'keys', Kind::List) : $values;

        if (! $this->condition instanceof Condition) {
            return $items;
        }

        $usesKey = Str::isMatch("~\\\${$this->key}\b~", $this->condition->php);
        $names = $usesKey ? "\${$this->item}, \${$this->key}" : "\${$this->item}";

        return Formula::filter($items, $names, $this->condition->php, $this->condition->variables());
    }

    /**
     * Whether contents look up the items in the same list.
     */
    private function looksItselfUp(string $blade): bool
    {
        return $this->list instanceof Reference
            && Str::contains($blade, $this->list->lookup(Reference::local($this->item))->php());
    }

    /**
     * Name of the directive for the loop.
     */
    private function directive(): string
    {
        return $this->hasElse ? 'forelse' : 'foreach';
    }

    /**
     * Name for one of the values in a list.
     */
    private static function singular(Operand $list): string
    {
        $name = Str::replace(['-', ' '], '_', $list->name() ?? '');
        $singular = Str::singular($name);

        return $singular === $name ? 'item' : $singular;
    }
}
