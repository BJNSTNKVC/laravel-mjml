<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\View;

use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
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
     * Render the components along with the markup around them.
     */
    #[Override]
    public function toHtml(): string
    {
        return Collection::make($this->parts())
            ->map(fn (HtmlString|Component $part): string => $part->toHtml())
            ->implode('');
    }

    /**
     * Contents in order, each of them printable on its own.
     *
     * @return array<int, HtmlString|Component>
     */
    public function parts(): array
    {
        return Arr::map(
            $this->parts,
            fn (string|Component $part): HtmlString|Component => is_string($part) ? new HtmlString($part) : $part,
        );
    }

    /**
     * Whether a part gets no markup around it.
     */
    public function leavesAsIs(HtmlString|Component $part): bool
    {
        return ! $part instanceof BodyComponent || $part->isRaw();
    }
}
