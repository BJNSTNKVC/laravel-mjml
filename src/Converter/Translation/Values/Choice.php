<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Values;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Statement;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Condition;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\End;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Otherwise;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Output;
use Bjnstnkvc\Mjml\Converter\Writing\Escaper;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

readonly class Choice
{
    /**
     * Create a new choice instance.
     *
     * @param  string  $condition  Condition in PHP.
     * @param  list<self|Output|string>  $contents  What to print when it gives true.
     * @param  list<self|Output|string>  $others  What to print when it gives false.
     */
    private function __construct(
        private string $condition,
        private array $contents,
        private array $others,
    ) {
        //
    }

    /**
     * Read what depends on a condition.
     *
     * @param  list<Statement|string>  $parts  Everything after the condition, of which it takes its own.
     */
    public static function read(Condition $condition, array &$parts): self
    {
        [$contents, $end] = self::contents($parts);

        $others = match (true) {
            ! $end instanceof Otherwise => [],
            $end->condition instanceof Condition => [self::read($end->condition, $parts)],
            default => self::contents($parts)[0],
        };

        return new self($condition->php, $contents, $others);
    }

    /**
     * Write the choice as an echo in an attribute.
     */
    public function toBlade(): string
    {
        return $this->isPlain() ? "{{ {$this->php(isHtml: false)} }}" : "{!! ({$this->php(isHtml: true)}) !!}";
    }

    /**
     * Take the contents up to the next part.
     *
     * @param  list<Statement|string>  $parts
     * @return array{list<self|Output|string>, End|Otherwise|null}
     */
    private static function contents(array &$parts): array
    {
        $contents = [];

        while (($part = array_shift($parts)) !== null && ! $part instanceof End && ! $part instanceof Otherwise) {
            if ($part instanceof Condition) {
                $contents[] = self::read($part, $parts);
            } elseif (is_string($part) || $part instanceof Output) {
                $contents[] = $part;
            }
        }

        return [$contents, $part];
    }

    /**
     * Whether Blade can escape whatever it prints as one value.
     */
    private function isPlain(): bool
    {
        if (count($this->contents) > 1 || count($this->others) > 1) {
            return false;
        }

        return Collection::make([...$this->contents, ...$this->others])->every(fn (self|Output|string $part): bool => match (true) {
            $part instanceof self => $part->isPlain(),
            $part instanceof Output => ! $part->isHtml,
            default => Str::doesntContain(Escaper::string($part), '&'),
        });
    }

    /**
     * Write the choice in PHP.
     *
     * @param  bool  $isHtml  Whether its values are escaped here.
     */
    private function php(bool $isHtml): string
    {
        $contents = self::join($this->contents, $isHtml);
        $others = self::join($this->others, $isHtml);
        $condition = Str::endsWith($this->condition, ' ?? null') ? "({$this->condition})" : $this->condition;

        return "{$condition} ? {$contents} : {$others}";
    }

    /**
     * Write contents in PHP, joined together.
     *
     * @param  list<self|Output|string>  $contents
     * @param  bool  $isHtml  Whether its values are escaped here.
     */
    private static function join(array $contents, bool $isHtml): string
    {
        if ($contents === []) {
            return "''";
        }

        return Collection::make($contents)
            ->map(fn (self|Output|string $part): string => match (true) {
                $part instanceof self => "({$part->php($isHtml)})",
                is_string($part) => Escaper::string($part),
                $isHtml && ! $part->isHtml => "e({$part->php()})",
                default => $part->part(),
            })
            ->implode('.');
    }
}
