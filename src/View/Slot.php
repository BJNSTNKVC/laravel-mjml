<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\View;

use Illuminate\View\ComponentSlot;
use Override;

class Slot extends ComponentSlot
{
    /**
     * Create a new slot instance.
     *
     * @param  string  $contents  Contents with placeholders.
     * @param  list<string|Component>  $parts  Contents with components in place of the placeholders.
     */
    public function __construct(string $contents, private readonly array $parts)
    {
        parent::__construct($contents);
    }

    /**
     * Copy the slot, leaving out the components with a tag.
     */
    public function without(string $tag): self
    {
        return new self($this->contents, array_values(array_filter(
            $this->parts,
            fn (string|Component $part): bool => is_string($part) || $part->componentName !== $tag,
        )));
    }

    /**
     * Render the components along with the markup around them.
     */
    #[Override]
    public function toHtml(): string
    {
        return implode('', array_map(
            fn (string|Component $part): string => $part instanceof Component ? $part->toHtml() : $part,
            $this->parts,
        ));
    }
}
