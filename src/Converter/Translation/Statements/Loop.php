<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Statements;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Block;
use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Operand;
use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Statement;
use Bjnstnkvc\Mjml\Converter\Translation\Enums\Kind;
use Bjnstnkvc\Mjml\Converter\Translation\Enums\Reach;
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
     * @param  Reach  $reach  Where its assignments end.
     * @param  list<string>  $names  Names of the item and its key.
     * @param  array<string, string>  $kept  Variables of the names that end with it.
     * @param  list<Assignment>  $defaults  Assignments that run before it.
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
        private Reach $reach = Reach::Item,
        private array $names = [],
        private array $kept = [],
        private array $defaults = [],
    ) {
        parent::__construct($scope);
    }

    /**
     * Create a loop through the values of a list.
     *
     * @param  string|null  $item  Name the file gives the current value.
     * @param  string|null  $key  Name the file gives its key.
     * @param  bool  $mayTakeKeys  Whether it may go through the keys instead.
     * @param  Reach  $reach  Where its assignments end.
     */
    public static function over(
        Operand $list,
        Scope $scope,
        ?string $item = null,
        ?string $key = null,
        bool $mayTakeKeys = false,
        Reach $reach = Reach::Item,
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

        $inside = $scope->loop($itemVariable, $keyVariable, $reach)->with($names);

        return new self(
            $list,
            $itemVariable,
            $keyVariable,
            $inside,
            $key !== null,
            mayTakeKeys: $mayTakeKeys,
            reach: $reach,
            names: array_keys($names),
        );
    }

    /**
     * Write the statement in Blade.
     */
    public function toBlade(): string
    {
        $defaults = Collection::make($this->defaults)->map(fn (Assignment $default): string => $default->toBlade());
        $directive = $this->directive();
        $item = $this->hasKey ? "\${$this->key} => \${$this->item}" : "\${$this->item}";

        return "{$defaults->implode('')}@{$directive}({$this->items()->items()} as {$item})";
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

        return [...$variables, ...$this->items()->variables];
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
     * Scope of the part for an empty list.
     */
    public function otherwise(Scope $before): Scope
    {
        return match ($this->reach) {
            Reach::Item => $before->nested(),
            Reach::Loop => $before->rename($this->kept),
            Reach::Email => $before,
        };
    }

    /**
     * Scope of what comes after the loop.
     *
     * @param  list<Scope>  $ends  Scopes at the end of its parts.
     */
    public function after(Scope $before, array $ends): Scope
    {
        if ($this->reach === Reach::Item) {
            return $before;
        }

        $names = [...$this->names, ...$this->own($before, $ends), ...$before->unchanged($this->scope, $ends)];
        $outcomes = Arr::map($ends, fn (Scope $end): Scope => $end->restore($names, $before));

        return $before->join([...array_values($outcomes), $before]);
    }

    /**
     * Names assigned in the loop that end with it.
     *
     * @param  list<Scope>  $ends  Scopes at the end of its parts.
     * @return list<string>
     */
    public function own(Scope $before, array $ends): array
    {
        if ($this->reach !== Reach::Loop) {
            return [];
        }

        $names = Collection::make($ends)
            ->flatMap(fn (Scope $end): array => $end->beyond($before))
            ->diff($this->names)
            ->unique();

        return array_values($names->all());
    }

    /**
     * Copy the loop with variables for its own names.
     *
     * @param  array<string, bool>  $names  Whether each is read before it gets a value.
     */
    public function keep(array $names): self
    {
        $new = Arr::where($names, fn (bool $isRead, string $name): bool => ! $this->scope->named($name) instanceof Reference);
        $kept = Arr::map($new, fn (bool $isRead, string $name): string => $this->scope->pick($name));
        $scope = $this->scope->rename($kept);

        $defaults = Collection::make($new)
            ->filter()
            ->keys()
            ->map(fn (string $name): ?Assignment => Assignment::to($name, Reference::possible($name), $scope))
            ->whereNotNull();

        return $this->copy(scope: $scope, kept: $kept, defaults: array_values($defaults->all()));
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
     *
     * @param  array<string, string>|null  $kept
     * @param  list<Assignment>|null  $defaults
     */
    private function copy(
        ?Scope $scope = null,
        ?bool $hasKey = null,
        ?bool $hasElse = null,
        ?Condition $condition = null,
        ?bool $takesKeys = null,
        ?array $kept = null,
        ?array $defaults = null,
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
            $this->reach,
            $this->names,
            $kept ?? $this->kept,
            $defaults ?? $this->defaults,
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
