<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Values;

use Bjnstnkvc\Mjml\Converter\Translation\Enums\Place;

readonly class Role
{
    /**
     * Create a new role instance.
     *
     * @param  Place  $place  Where it is in a block.
     * @param  string  $block  Name that the start and end of the block share.
     * @param  bool  $isAssignment  Whether it assigns a value and prints nothing.
     */
    private function __construct(
        public Place $place,
        public string $block = '',
        public bool $isAssignment = false,
    ) {
        //
    }

    /**
     * Create the role of an expression that starts a block.
     */
    public static function opens(string $block): self
    {
        return new self(Place::Start, $block);
    }

    /**
     * Create the role of one that starts another part.
     */
    public static function continues(): self
    {
        return new self(Place::Middle);
    }

    /**
     * Create the role of an expression that ends a block.
     */
    public static function closes(string $block): self
    {
        return new self(Place::End, $block);
    }

    /**
     * Create the role of an expression without a block.
     */
    public static function standsAlone(): self
    {
        return new self(Place::Outside);
    }

    /**
     * Create the role of an expression that assigns a value.
     */
    public static function assigns(): self
    {
        return new self(Place::Outside, isAssignment: true);
    }

    /**
     * Whether the expression belongs to a block.
     */
    public function isInBlock(): bool
    {
        return $this->place !== Place::Outside;
    }
}
