<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Values;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;

readonly class Reference
{
    /**
     * Pattern of a key that is safe in a view.
     */
    private const string KEY = '~^[\p{L}\p{N}_-]+(?: [\p{L}\p{N}_-]+)*$~Du';

    /**
     * Create a new reference instance.
     *
     * @param  string  $base  PHP that gives the value the path starts at.
     * @param  string  $optional  The same, for a view that may lack its variable.
     * @param  list<string>  $variables  Names of the variables a view has to get.
     * @param  list<string>  $keys  Path to the value.
     * @param  string|null  $name  Name of the variable it starts at.
     * @param  bool  $isBoolean  Whether the value is always true or false.
     */
    private function __construct(
        private string $base,
        private string $optional,
        public array $variables = [],
        private array $keys = [],
        private ?string $name = null,
        public bool $isBoolean = false,
    ) {
        //
    }

    /**
     * Refer to a variable that the view gets.
     */
    public static function variable(string $name): self
    {
        return new self("\${$name}", "\${$name} ?? null", [$name], name: $name);
    }

    /**
     * Refer to a variable that the view sets itself.
     */
    public static function local(string $name): self
    {
        return new self("\${$name}", "\${$name}", name: $name);
    }

    /**
     * Refer to a property of the loop around.
     */
    public static function loop(string $property, bool $isBoolean = false): self
    {
        return new self("\$loop->{$property}", "\$loop->{$property}", isBoolean: $isBoolean);
    }

    /**
     * Whether a key can be written in a view.
     */
    public static function accepts(string $key): bool
    {
        return Str::isMatch(self::KEY, $key);
    }

    /**
     * Refer to a value inside this one.
     */
    public function get(string ...$keys): self
    {
        if ($keys === []) {
            return $this;
        }

        return new self($this->base, $this->optional, $this->variables, array_values([...$this->keys, ...$keys]), $this->name);
    }

    /**
     * Refer to the value inside this one under another's name.
     */
    public function lookup(self $key): self
    {
        $php = "data_get({$this->optional()}, [{$key->optional()}])";
        $variables = Collection::make([...$this->variables, ...$key->variables])->unique()->all();

        return new self($php, $php, array_values($variables));
    }

    /**
     * Refer to the length of the value.
     */
    public function length(): self
    {
        return new self("Value::length({$this->php()})", "Value::length({$this->optional()})", $this->variables);
    }

    /**
     * Name of the value.
     */
    public function name(): ?string
    {
        return Collection::make($this->keys)->last() ?? $this->name;
    }

    /**
     * Write PHP that gives the value.
     */
    public function php(): string
    {
        return $this->at($this->base);
    }

    /**
     * Write PHP that gives the value of an optional variable.
     */
    public function optional(): string
    {
        return $this->at($this->optional);
    }

    /**
     * Write PHP that gives the value, or an empty list.
     */
    public function items(): string
    {
        return Str::of($this->optional())
            ->replaceEnd(' ?? null', '')
            ->append(' ?? []')
            ->toString();
    }

    /**
     * Write PHP that follows the path from a value.
     */
    private function at(string $base): string
    {
        $path = Collection::make($this->keys)->implode('.');

        return $path === '' ? $base : "data_get({$base}, '{$path}')";
    }
}
