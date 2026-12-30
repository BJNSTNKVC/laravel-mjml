<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation;

use Bjnstnkvc\Mjml\Converter\Translation\Enums\Place;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Role;
use Illuminate\Support\Arr;

class Outline
{
    /**
     * Marks of each whole block, by its first one.
     *
     * @var array<int, non-empty-list<int>>
     */
    private array $blocks = [];

    /**
     * Marks of the blocks still open, from the outside in.
     *
     * @var list<array{string, non-empty-list<int>}>
     */
    private array $open = [];

    /**
     * Marks that belong to a whole block.
     *
     * @var array<int, true>
     */
    private array $matched = [];

    /**
     * Find the blocks that expressions make up.
     *
     * @param  array<int, Role>  $roles  Roles of the expressions, by mark.
     */
    public function __construct(private readonly array $roles)
    {
        foreach ($roles as $mark => $role) {
            match ($role->place) {
                Place::Start => $this->open[] = [$role->block, [$mark]],
                Place::Middle => $this->continue($mark),
                Place::End => $this->close($mark, $role->block),
                Place::Outside => null,
            };
        }
    }

    /**
     * Marks of the block that one starts, end included.
     *
     * @return non-empty-list<int>|null
     */
    public function block(int $mark): ?array
    {
        return $this->blocks[$mark] ?? null;
    }

    /**
     * Whether an expression belongs to a block that isn't whole.
     */
    public function isLoose(int $mark): bool
    {
        return $this->roles[$mark]->isInBlock() && ! Arr::exists($this->matched, $mark);
    }

    /**
     * Whether an expression starts a block that never ends.
     */
    public function isUnfinished(int $mark): bool
    {
        return $this->roles[$mark]->place === Place::Start && $this->isLoose($mark);
    }

    /**
     * Whether an expression ends a block.
     */
    public function isEnd(int $mark): bool
    {
        return $this->roles[$mark]->place === Place::End;
    }

    /**
     * Add a part to the innermost block.
     */
    private function continue(int $mark): void
    {
        $last = count($this->open) - 1;

        if ($last >= 0) {
            $this->open[$last][1][] = $mark;
        }
    }

    /**
     * Close the innermost block with a name.
     */
    private function close(int $mark, string $name): void
    {
        $names = Arr::pluck($this->open, 0);

        if (! in_array($name, $names, true)) {
            return;
        }

        while (($open = array_pop($this->open)) !== null) {
            [$block, $marks] = $open;

            if ($block !== $name) {
                continue;
            }

            $this->blocks[$marks[0]] = [...$marks, $mark];
            $this->matched += array_fill_keys([...$marks, $mark], true);

            return;
        }
    }
}
