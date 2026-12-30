<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Values;

use Bjnstnkvc\Mjml\Converter\Values\Variable;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

readonly class Scope
{
    /**
     * Create a new scope instance.
     *
     * @param  list<string>  $taken  Names of variables that blocks can't use.
     * @param  list<Reference|null>  $contexts  Values that names refer to, from the outside in.
     * @param  array<string, Reference>  $names  Values the blocks around give a name.
     * @param  list<string>  $loops  Variables with the keys of the loops around.
     */
    private function __construct(
        private array $taken,
        private array $contexts,
        private array $names = [],
        private array $loops = [],
    ) {
        //
    }

    /**
     * Create the scope of a whole email.
     *
     * @param  list<string>  $taken  Names of the variables it gets.
     */
    public static function email(array $taken = []): self
    {
        return new self($taken, [null]);
    }

    /**
     * Create the scope of a block that isn't supported.
     */
    public function unknown(): self
    {
        return new self($this->taken, []);
    }

    /**
     * Create the scope of a block that enters a value.
     */
    public function enter(Reference $context): self
    {
        return new self($this->taken, [...$this->contexts, $context], $this->names, $this->loops);
    }

    /**
     * Create the scope of a block that names values.
     *
     * @param  array<string, Reference>  $names
     */
    public function with(array $names): self
    {
        return new self($this->taken, $this->contexts, [...$this->names, ...$names], $this->loops);
    }

    /**
     * Create the scope of a loop.
     *
     * @param  string  $item  Variable with the item.
     * @param  string  $key  Variable with its key.
     */
    public function loop(string $item, string $key): self
    {
        return new self([...$this->taken, $item, $key], $this->contexts, $this->names, [...$this->loops, $key]);
    }

    /**
     * Find the value of a name.
     */
    public function find(string $name): ?Reference
    {
        return $this->named($name) ?? $this->read([$name]);
    }

    /**
     * Find a value that a block around gave a name.
     */
    public function named(string $name): ?Reference
    {
        return $this->names[$name] ?? null;
    }

    /**
     * Find a value in what names refer to.
     *
     * @param  list<string>  $keys  Path to the value.
     * @param  int  $levels  Number of blocks to go up.
     */
    public function read(array $keys, int $levels = 0): ?Reference
    {
        $index = count($this->contexts) - 1 - $levels;

        if (! Arr::exists($this->contexts, $index)) {
            return null;
        }

        $context = $this->contexts[$index];

        return $context instanceof Reference ? $context->get(...$keys) : $this->shared($keys);
    }

    /**
     * Find a value in the variables of the email.
     *
     * @param  list<string>  $keys  Path to the value.
     */
    public function shared(array $keys): ?Reference
    {
        $name = Arr::first($keys);

        return $name !== null && self::accepts($name)
            ? Reference::variable($name)->get(...array_slice($keys, 1))
            : null;
    }

    /**
     * Find the key of the item in a loop around.
     *
     * @param  int  $levels  Number of loops to go up.
     */
    public function key(int $levels = 0): ?Reference
    {
        $key = $this->loops[count($this->loops) - 1 - $levels] ?? null;

        return $key === null ? null : Reference::local($key);
    }

    /**
     * Find a property of a loop around.
     *
     * @param  int  $levels  Number of loops to go up.
     */
    public function progress(string $property, int $levels = 0, bool $isBoolean = false): ?Reference
    {
        if ($levels >= count($this->loops)) {
            return null;
        }

        return Reference::loop(Str::repeat('parent->', $levels).$property, $isBoolean);
    }

    /**
     * Pick a variable that nothing around uses.
     */
    public function pick(string $wanted): string
    {
        $name = self::accepts($wanted) ? $wanted : 'item';
        $free = $name;

        for ($number = 2; in_array($free, $this->taken, true); $number++) {
            $free = "{$name}{$number}";
        }

        return $free;
    }

    /**
     * Whether a view can have a variable with a name.
     */
    private static function accepts(string $name): bool
    {
        return $name !== 'loop' && Variable::accepts($name);
    }
}
