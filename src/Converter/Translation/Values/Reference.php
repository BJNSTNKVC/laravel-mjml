<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Values;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Operand;
use Bjnstnkvc\Mjml\Converter\Translation\Enums\Kind;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Override;

readonly class Reference extends Operand
{
    /**
     * Pattern of a key that is safe in a view.
     */
    private const string KEY = '~^[\p{L}\p{N}_-]+(?: [\p{L}\p{N}_-]+)*$~Du';

    /**
     * Create a new reference instance.
     *
     * @param  string  $base  Value the path starts at, in PHP.
     * @param  string  $optional  The same, when its variable may be missing.
     * @param  list<string>  $variables  Names of the variables it needs.
     * @param  list<string>  $keys  Path to the value.
     * @param  string|null  $name  Name of the variable it starts at.
     * @param  Kind  $kind  Kind of the value.
     */
    private function __construct(
        private string $base,
        private string $optional,
        array $variables = [],
        private array $keys = [],
        private ?string $name = null,
        Kind $kind = Kind::Unknown,
    ) {
        parent::__construct($variables, $kind);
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
    public static function local(string $name, Kind $kind = Kind::Unknown): self
    {
        return new self("\${$name}", "\${$name}", name: $name, kind: $kind);
    }

    /**
     * Refer to a variable that the view only sometimes sets.
     */
    public static function possible(string $name, Kind $kind = Kind::Unknown): self
    {
        return new self("\${$name} ?? null", "\${$name} ?? null", [$name], name: $name, kind: $kind);
    }

    /**
     * Refer to a property of the loop around.
     */
    public static function loop(string $property, bool $isBoolean = false): self
    {
        $php = "\$loop->{$property}";

        return new self($php, $php, kind: $isBoolean ? Kind::Boolean : Kind::Number);
    }

    /**
     * Refer to another value, to follow a path from it.
     */
    public static function to(Operand $value): self
    {
        return $value instanceof self ? $value : new self($value->php(), $value->optional(), $value->variables);
    }

    /**
     * Whether a key can be written in a view.
     */
    public static function accepts(string $key): bool
    {
        return Str::isMatch(self::KEY, $key);
    }

    /**
     * Write the value in PHP.
     */
    public function php(): string
    {
        return $this->at($this->base);
    }

    /**
     * Write the value in PHP, even without its variable.
     */
    public function optional(): string
    {
        return $this->at($this->optional);
    }

    /**
     * Copy the value without its kind.
     */
    public function untyped(): self
    {
        return new self($this->base, $this->optional, $this->variables, $this->keys, $this->name);
    }

    /**
     * Name of the value.
     */
    #[Override]
    public function name(): ?string
    {
        return Collection::make($this->keys)->last() ?? $this->name;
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
    public function lookup(Operand $key): self
    {
        $text = $key->kind === Kind::Text ? "(string) {$key->part(isOptional: true)}" : $key->optional();
        $php = "data_get({$this->optional()}, [{$text}])";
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
     * Write the path to the value in PHP.
     */
    private function at(string $base): string
    {
        $path = Collection::make($this->keys)->implode('.');

        return $path === '' ? $base : "data_get({$base}, '{$path}')";
    }
}
