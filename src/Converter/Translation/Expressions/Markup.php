<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Expressions;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Operand;
use Bjnstnkvc\Mjml\Converter\Translation\Enums\Kind;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Output;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Formula;
use Illuminate\Support\Arr;
use WeakMap;

readonly class Markup
{
    /**
     * Values with HTML, as they are printed.
     *
     * @var WeakMap<Operand, Operand>
     */
    private WeakMap $html;

    /**
     * Escaped values, as they were before.
     *
     * @var WeakMap<Operand, Operand>
     */
    private WeakMap $escaped;

    /**
     * Create a new markup instance.
     */
    public function __construct()
    {
        $this->html = new WeakMap;
        $this->escaped = new WeakMap;
    }

    /**
     * Remember that a value has HTML.
     *
     * @param  Operand|null  $html  Value as it is printed, when that differs.
     */
    public function add(Operand $value, ?Operand $html = null): Operand
    {
        $this->html[$value] = $html ?? $value;

        return $value;
    }

    /**
     * Whether some of these values have HTML.
     */
    public function includes(Operand ...$values): bool
    {
        return Arr::first($values, fn (Operand $value): bool => isset($this->html[$value])) !== null;
    }

    /**
     * Copy a value that is printed without escaping it.
     */
    public function raw(Operand $value): Operand
    {
        return $this->add(clone $value, $value);
    }

    /**
     * Escape a value for HTML.
     */
    public function escape(Operand $value): Operand
    {
        $escaped = $this->add(Formula::call('e', Kind::Text, $value));

        $this->escaped[$escaped] = $value;

        return $escaped;
    }

    /**
     * Value as HTML, escaped unless it is that already.
     */
    public function print(Operand $value): Operand
    {
        $isPlain = $value instanceof Formula && $value->text !== null;

        return $this->html[$value] ?? ($isPlain ? $value : Formula::call('e', Kind::Text, $value));
    }

    /**
     * Create the statement that prints a value.
     */
    public function output(Operand $value): Output
    {
        return match (true) {
            isset($this->escaped[$value]) => new Output($this->escaped[$value]),
            isset($this->html[$value]) => new Output($this->html[$value], isHtml: true),
            default => new Output($value),
        };
    }
}
