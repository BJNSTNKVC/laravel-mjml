<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Values;

use Bjnstnkvc\Mjml\Converter\Translation\Enums\Kind;
use Bjnstnkvc\Mjml\Converter\Translation\Enums\Reach;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Assignment;
use Bjnstnkvc\Mjml\Converter\Values\Variable;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

readonly class Scope
{
    /**
     * Create a new scope instance.
     *
     * @param  list<string>  $taken  Names of variables that blocks can't use.
     * @param  list<string>  $assigned  Names the file assigns values to.
     * @param  list<Reference|null>  $contexts  Values that names refer to, from the outside in.
     * @param  array<string, Reference>  $names  Values that blocks and assignments give a name.
     * @param  list<string>  $loops  Variables with the keys of the loops around.
     * @param  list<string>|null  $own  Names from the loop itself, inside of one.
     */
    private function __construct(
        public array $taken,
        private array $assigned,
        private array $contexts,
        private array $names = [],
        private array $loops = [],
        private ?array $own = null,
    ) {
        //
    }

    /**
     * Create the scope of a whole email.
     *
     * @param  list<string>  $taken  Names of the variables it uses.
     * @param  list<string>  $assigned  Names it assigns values to.
     */
    public static function email(array $taken = [], array $assigned = []): self
    {
        return new self($taken, $assigned, [null]);
    }

    /**
     * Create the scope of a block that isn't supported.
     */
    public function unknown(): self
    {
        return new self($this->taken, $this->assigned, []);
    }

    /**
     * Create the scope of a block that enters a value.
     */
    public function enter(Reference $context): self
    {
        return new self($this->taken, $this->assigned, [...$this->contexts, $context], $this->names, $this->loops, $this->own);
    }

    /**
     * Create the scope of a block that names values.
     *
     * @param  array<string, Reference>  $names
     */
    public function with(array $names): self
    {
        $own = $this->own === null ? null : [...$this->own, ...array_keys($names)];

        return new self($this->taken, $this->assigned, $this->contexts, [...$this->names, ...$names], $this->loops, $own);
    }

    /**
     * Create the scope of a loop.
     *
     * @param  string  $item  Variable with the item.
     * @param  string  $key  Variable with its key.
     * @param  Reach  $reach  Where its assignments end.
     */
    public function loop(string $item, string $key, Reach $reach = Reach::Item): self
    {
        $names = match ($reach) {
            Reach::Item => $this->names,
            Reach::Loop => $this->untyped(),
            Reach::Email => $this->recurring(),
        };

        return new self(
            [...$this->taken, $item, $key],
            $this->assigned,
            $this->contexts,
            $names,
            [...$this->loops, $key],
            $reach === Reach::Item ? [] : null,
        );
    }

    /**
     * Create the scope of an arrow function.
     *
     * @param  list<string>  $names  Names of its parameters.
     */
    public function callback(array $names): self
    {
        $scope = $this;

        foreach ($names as $name) {
            $scope = $scope->rename([$name => $scope->pick($name)]);
        }

        return $scope;
    }

    /**
     * Create the scope of names with variables of their own.
     *
     * @param  array<string, string>  $variables  Variables by the name they stand for.
     */
    public function rename(array $variables): self
    {
        $names = Arr::map($variables, fn (string $variable): Reference => Reference::local($variable));

        return $this->with($names)->take(array_values($variables));
    }

    /**
     * Create the scope of a part with its own assignments.
     */
    public function nested(): self
    {
        return new self($this->taken, $this->assigned, $this->contexts, $this->names, $this->loops, []);
    }

    /**
     * Copy the scope with names as they are in another.
     *
     * @param  list<string>  $names
     */
    public function restore(array $names, self $other): self
    {
        $restored = Collection::make($this->names)
            ->except($names)
            ->merge(Collection::make($other->names)->only($names))
            ->all();

        return new self($this->taken, $this->assigned, $this->contexts, $restored, $this->loops, $this->own);
    }

    /**
     * Names that another scope does not have.
     *
     * @return list<string>
     */
    public function beyond(self $other): array
    {
        return array_keys(array_diff_key($this->names, $other->names));
    }

    /**
     * Names that keep their value in a loop.
     *
     * @param  self  $inside  Scope at the start of the loop.
     * @param  list<self>  $ends  Scopes at the end of its parts.
     * @return list<string>
     */
    public function unchanged(self $inside, array $ends): array
    {
        $names = Collection::make($this->names)
            ->keys()
            ->filter(fn (string $name): bool => Collection::make($ends)->every(
                fn (self $end): bool => in_array($end->named($name), [$inside->named($name), $this->named($name)], true),
            ));

        return array_values($names->all());
    }

    /**
     * Copy the scope with nothing about the loops around.
     */
    public function withoutLoops(): self
    {
        return new self($this->taken, $this->assigned, $this->contexts, $this->names, own: $this->own);
    }

    /**
     * Create the scope after an assignment.
     */
    public function assign(string $name, Kind $kind): ?self
    {
        if ($this->contexts === [] || ! self::accepts($name)) {
            return null;
        }

        $variable = $this->owns($name) ? $this->named($name)?->name() ?? $name : $this->pick($name);

        return $this->with([$name => Reference::local($variable, $kind)])->take([$variable]);
    }

    /**
     * Create the scope after a condition.
     *
     * @param  non-empty-list<self>  $outcomes  Scopes that its parts can end with.
     */
    public function join(array $outcomes): self
    {
        $names = [];

        foreach ($this->changes($outcomes) as $name => $variable) {
            $values = Arr::map($outcomes, fn (self $outcome): ?Reference => $outcome->named($name));
            $kind = Kind::common(...Arr::map($values, fn (?Reference $value): Kind => $value->kind ?? Kind::Unknown));

            $isCertain = $this->own !== null
                || Collection::make($values)->every(fn (?Reference $value): bool => $value?->variables === []);

            $names[$name] = $isCertain ? Reference::local($variable, $kind) : Reference::possible($variable, $kind);
        }

        return $names === [] ? $this : $this->with($names)->take(array_values($this->changes($outcomes)));
    }

    /**
     * Assignments a loop runs before a condition.
     *
     * @param  non-empty-list<self>  $outcomes  Scopes that its parts can end with.
     * @return list<Assignment>
     */
    public function defaults(array $outcomes): array
    {
        if ($this->own === null) {
            return [];
        }

        $defaults = Collection::make($this->changes($outcomes))
            ->keys()
            ->reject(fn (string $name): bool => Collection::make($outcomes)->every(fn (self $outcome): bool => $outcome->owns($name)))
            ->map(fn (string $name): ?Assignment => Assignment::to($name, $this->named($name) ?? Reference::possible($name), $this))
            ->whereNotNull();

        return array_values($defaults->all());
    }

    /**
     * Find the value of a name.
     */
    public function find(string $name): ?Reference
    {
        return $this->named($name) ?? $this->read([$name]);
    }

    /**
     * Find a value named by a block or assignment.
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

        if (! in_array($name, $this->taken, true)) {
            return $name;
        }

        $used = [...$this->taken, ...$this->assigned];

        for ($number = 2; in_array("{$name}{$number}", $used, true); $number++) {
            //
        }

        return "{$name}{$number}";
    }

    /**
     * Whether a name keeps its variable in an assignment.
     */
    private function owns(string $name): bool
    {
        return $this->own === null || in_array($name, $this->own, true);
    }

    /**
     * Names that can have the value of an earlier item.
     *
     * @return array<string, Reference>
     */
    private function recurring(): array
    {
        $assigned = Collection::make($this->assigned)
            ->filter(fn (string $name): bool => self::accepts($name))
            ->mapWithKeys(fn (string $name): array => [$name => Reference::possible($name)])
            ->all();

        return [...$assigned, ...$this->untyped()];
    }

    /**
     * Names whose value can become one of another kind.
     *
     * @return array<string, Reference>
     */
    private function untyped(): array
    {
        return Arr::map($this->names, fn (Reference $value): Reference => $value->untyped());
    }

    /**
     * Copy the scope with variables that nothing else can use.
     *
     * @param  list<string>  $variables
     */
    private function take(array $variables): self
    {
        $taken = Collection::make([...$this->taken, ...$variables])->unique();

        return new self(array_values($taken->all()), $this->assigned, $this->contexts, $this->names, $this->loops, $this->own);
    }

    /**
     * Variables of the names a condition assigns.
     *
     * @param  non-empty-list<self>  $outcomes
     * @return array<string, string>
     */
    private function changes(array $outcomes): array
    {
        $changes = [];

        foreach ($outcomes as $outcome) {
            foreach ($outcome->names as $name => $value) {
                if ($value !== $this->named($name)) {
                    $changes[$name] = $value->name() ?? $name;
                }
            }
        }

        return $changes;
    }

    /**
     * Whether a view can have a variable with a name.
     */
    private static function accepts(string $name): bool
    {
        return $name !== 'loop' && Variable::accepts($name);
    }
}
