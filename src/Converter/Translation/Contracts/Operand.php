<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Contracts;

use Bjnstnkvc\Mjml\Converter\Translation\Enums\Check;
use Bjnstnkvc\Mjml\Converter\Translation\Enums\Kind;
use Illuminate\Support\Str;

abstract readonly class Operand
{
    /**
     * Create a new operand instance.
     *
     * @param  list<string>  $variables  Names of the variables it needs.
     * @param  Kind  $kind  Kind of the value.
     */
    public function __construct(
        public array $variables = [],
        public Kind $kind = Kind::Unknown,
    ) {
        //
    }

    /**
     * Write the value in PHP.
     */
    abstract public function php(): string;

    /**
     * Write the value in PHP, even without its variable.
     */
    abstract public function optional(): string;

    /**
     * Copy the value without its kind.
     */
    abstract public function untyped(): self;

    /**
     * Name of the value.
     */
    public function name(): ?string
    {
        return null;
    }

    /**
     * Whether the value is always true or false.
     */
    public function isBoolean(): bool
    {
        return $this->kind === Kind::Boolean;
    }

    /**
     * Whether template languages print the value in their own way.
     */
    public function isUnprintable(): bool
    {
        return $this->kind->isUnprintable();
    }

    /**
     * Write the condition that the value passes a check.
     */
    public function condition(Check $check = Check::Truthy): string
    {
        return $check->php($this);
    }

    /**
     * Write the value in PHP as a list.
     */
    public function items(): string
    {
        return $this->or('[]');
    }

    /**
     * Write the value in PHP, with a fallback.
     *
     * @param  string  $fallback  Fallback in PHP.
     */
    public function or(string $fallback): string
    {
        $value = Str::endsWith($this->optional(), ' ?? null')
            ? Str::replaceEnd(' ?? null', '', $this->optional())
            : $this->part(isOptional: true);

        return "{$value} ?? {$fallback}";
    }

    /**
     * Write the value in PHP, with brackets where needed.
     *
     * @param  bool  $isOptional  Whether its variable may be missing.
     */
    public function part(bool $isOptional = false): string
    {
        $php = $isOptional ? $this->optional() : $this->php();

        return $this->isCompound($php) ? "({$php})" : $php;
    }

    /**
     * Whether the value needs brackets next to an operator.
     */
    protected function isCompound(string $php): bool
    {
        return Str::endsWith($php, ' ?? null');
    }
}
