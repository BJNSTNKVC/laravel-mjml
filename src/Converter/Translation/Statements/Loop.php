<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Statements;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Block;
use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Statement;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Reference;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Scope;
use Illuminate\Support\Str;
use Override;

readonly class Loop extends Block
{
    /**
     * Create a new loop instance.
     *
     * @param  Reference  $list  Values to go through.
     * @param  string  $item  Variable with the current one.
     * @param  string  $key  Variable with its key.
     * @param  Scope  $scope  Scope of what is inside it.
     * @param  bool  $hasKey  Whether anything uses the key.
     * @param  bool  $hasElse  Whether it has a part for an empty list.
     */
    private function __construct(
        private Reference $list,
        private string $item,
        private string $key,
        Scope $scope,
        private bool $hasKey,
        private bool $hasElse = false,
    ) {
        parent::__construct($scope);
    }

    /**
     * Create a loop through the values of a list.
     *
     * @param  string|null  $item  Name the file gives the current value.
     * @param  string|null  $key  Name the file gives its key.
     */
    public static function over(Reference $list, Scope $scope, ?string $item = null, ?string $key = null): self
    {
        $itemVariable = $scope->pick($item ?? self::singular($list));
        $keyVariable = $scope->loop($itemVariable, $itemVariable)->pick($key ?? 'key');

        $names = [];

        if ($item !== null) {
            $names[$item] = Reference::local($itemVariable);
        }

        if ($key !== null) {
            $names[$key] = Reference::local($keyVariable);
        }

        $inside = $scope->loop($itemVariable, $keyVariable)->with($names);

        return new self($list, $itemVariable, $keyVariable, $inside, $key !== null);
    }

    /**
     * Write the statement in Blade.
     */
    public function toBlade(): string
    {
        $directive = $this->directive();
        $item = $this->hasKey ? "\${$this->key} => \${$this->item}" : "\${$this->item}";

        return "@{$directive}({$this->list->items()} as {$item})";
    }

    /**
     * Names of the variables a view needs for it.
     *
     * @return list<string>
     */
    #[Override]
    public function variables(): array
    {
        return $this->list->variables;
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

        $loop = new self($this->list, $this->item, $this->key, $this->scope, $this->hasKey, hasElse: true);

        return [$loop, new Otherwise(directive: 'empty'), new End($loop->directive())];
    }

    /**
     * Copy the loop with names that refer to its item.
     */
    public function entered(): self
    {
        $scope = $this->scope->enter(Reference::local($this->item));

        return new self($this->list, $this->item, $this->key, $scope, $this->hasKey, $this->hasElse);
    }

    /**
     * Copy the loop with its key, if contents use it.
     *
     * @param  list<Statement>  $contents
     */
    public function keyedFor(array $contents): self
    {
        $isUsed = false;

        foreach ($contents as $statement) {
            $isUsed = $isUsed || Str::isMatch("~\\\${$this->key}\b~", $statement->toBlade());
        }

        return new self($this->list, $this->item, $this->key, $this->scope, $this->hasKey || $isUsed, $this->hasElse);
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
    private static function singular(Reference $list): string
    {
        $name = Str::replace(['-', ' '], '_', $list->name() ?? '');
        $singular = Str::singular($name);

        return $singular === $name ? 'item' : $singular;
    }
}
