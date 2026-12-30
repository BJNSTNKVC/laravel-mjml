<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation;

use Bjnstnkvc\Mjml\Converter\Nodes\Directive;
use Bjnstnkvc\Mjml\Converter\Nodes\Text;
use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Statement;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Condition;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Literal;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Note;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Choice;
use Bjnstnkvc\Mjml\Converter\Writing\Escaper;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

readonly class Printer
{
    /**
     * Echo that prints nothing.
     */
    private const string NOTHING = "{{ '' }}";

    /**
     * Pattern of a directive at the end of a text.
     */
    private const string DIRECTIVE = '~(?<!\w)@\w+$~D';

    /**
     * Pattern of what Blade reads as part of a directive.
     */
    private const string CONTINUED = '~^(?:[\w@]|::|[ \t]*\()~';

    /**
     * Create a new printer instance.
     */
    public function __construct(private Translation $translation)
    {
        //
    }

    /**
     * Put the expressions back in a text.
     */
    public function restore(string $text): string
    {
        return $this->translation->script->restore($text);
    }

    /**
     * Notes in a text that is left out.
     *
     * @return list<Directive>
     */
    public function notes(Text $text): array
    {
        $notes = Collection::make($this->parts($text->text))
            ->whereInstanceOf(Note::class)
            ->map(fn (Note $note): Directive => new Directive($note, $text->line));

        return array_values($notes->all());
    }

    /**
     * Write HTML or CSS with its expressions.
     */
    public function html(string $html): string
    {
        return $this->join($this->parts($html));
    }

    /**
     * Write HTML with its expressions, and keep every line break.
     */
    public function preformatted(string $html): string
    {
        $parts = $this->parts(Str::replace(["\r\n", "\r"], "\n", $html));
        $directives = Collection::make($parts)->filter(
            fn (Statement|string $part): bool => $part instanceof Statement && $part->isDirective(),
        );

        // PHP leaves out the line break right after a directive. That is what template
        // languages do as well when it has a line of its own, along with the spaces
        // in front of it. Anywhere else it takes a second one to keep the first.
        foreach ($directives->keys() as $index) {
            $before = $parts[$index - 1] ?? '';
            $after = $parts[$index + 1] ?? '';

            if (! is_string($after) || ! Str::isMatch('~^[ \t]*\n~', $after)) {
                continue;
            }

            if (is_string($before) && Str::isMatch('~\n[ \t]*$~D', $before)) {
                $parts[$index - 1] = Str::rtrim($before, " \t");
                $parts[$index + 1] = Str::ltrim($after, " \t");
            } elseif (Str::startsWith($after, "\n")) {
                $parts[$index + 1] = "\n{$after}";
            }
        }

        return $this->join($parts);
    }

    /**
     * Write the attribute of a component with its expressions.
     */
    public function attribute(string $value): string
    {
        $written = '';
        $parts = self::merge(Arr::reject($this->parts($value), fn (Statement|string $part): bool => $part instanceof Note));

        while (($part = array_shift($parts)) !== null) {
            $written .= match (true) {
                is_string($part) => self::value($part, isBeforeEcho: $parts !== []),
                $part instanceof Condition => Choice::read($part, $parts)->toBlade(),
                default => $part->toBlade(),
            };
        }

        return $written;
    }

    /**
     * Split contents into texts and the statements between them.
     *
     * @return list<Statement|string>
     */
    private function parts(string $contents): array
    {
        return self::merge(Arr::map(
            $this->translation->script->split($contents),
            fn (int|string $part): Statement|string => is_int($part) ? $this->part($part) : $part,
        ));
    }

    /**
     * Statement of an expression, or the text it stays.
     */
    private function part(int $mark): Statement|string
    {
        $statement = $this->translation->statements[$mark] ?? null;

        return match (true) {
            $statement instanceof Literal => $statement->text,
            $statement instanceof Statement => $statement,
            default => $this->translation->script->expressions[$mark]->source,
        };
    }

    /**
     * Merge the texts that are next to each other.
     *
     * @param  array<int, Statement|string>  $parts
     * @return list<Statement|string>
     */
    private static function merge(array $parts): array
    {
        $merged = [];

        foreach ($parts as $part) {
            $last = array_pop($merged);

            if (is_string($part) && is_string($last)) {
                $merged[] = $last.$part;

                continue;
            }

            if ($last !== null) {
                $merged[] = $last;
            }

            $merged[] = $part;
        }

        return $merged;
    }

    /**
     * Join texts and statements, so that Blade tells them apart.
     *
     * @param  array<int, Statement|string>  $parts
     */
    private function join(array $parts): string
    {
        $written = '';
        $visible = '';

        foreach (self::settle($parts) as $part) {
            // Blade takes its comments out before it reads anything else, so whatever
            // is on both sides of one ends up next to each other. We have to look
            // through them to know what Blade is going to find there later on.
            if ($part instanceof Note) {
                $written .= Str::isMatch('~[@{]$~D', $visible) ? '' : $part->toBlade();

                continue;
            }

            $code = is_string($part) ? Escaper::text($part) : $part->toBlade();

            if (Str::isMatch(self::DIRECTIVE, $visible) && Str::isMatch(self::CONTINUED, $code)) {
                $code = self::NOTHING.$code;
            } elseif ($part instanceof Statement) {
                [$written, $visible] = self::separate($written, $visible, $part);
            }

            $written .= $code;
            $visible = Str::substr($visible.$code, -100);
        }

        return $written;
    }

    /**
     * Leave out the notes inside what Blade could run.
     *
     * @param  array<int, Statement|string>  $parts
     * @return list<Statement|string>
     */
    private static function settle(array $parts): array
    {
        $isRead = fn (Statement|string|null $part): bool => $part instanceof Statement && ! $part instanceof Note;

        $settled = Collection::make($parts)
            ->chunkWhile(fn (Statement|string $part, int $index, Collection $chunk): bool => ! $isRead($part) && ! $isRead($chunk->last()))
            ->flatMap(function (Collection $chunk): array {
                $texts = $chunk->filter(fn (Statement|string $part): bool => is_string($part));
                $escaped = $texts->map(fn (string $text): string => Escaper::text($text));

                return Escaper::text($texts->implode('')) === $escaped->implode('') ? $chunk->all() : [$texts->implode('')];
            });

        return array_values($settled->all());
    }

    /**
     * Keep the end of a text apart from a statement.
     *
     * @return array{string, string}
     */
    private static function separate(string $written, string $visible, Statement $statement): array
    {
        $signs = Str::match($statement->isDirective() ? '~@+$~D' : '~[@{]+$~D', $visible);

        if ($signs !== '') {
            $echo = Escaper::echo($signs);

            return [Str::replaceEnd($signs, $echo, $written), $echo];
        }

        if ($statement->isDirective() && Str::isMatch('~\w$~D', $visible)) {
            return [$written.self::NOTHING, self::NOTHING];
        }

        return [$written, $visible];
    }

    /**
     * Write a text in an attribute.
     */
    private static function value(string $text, bool $isBeforeEcho): string
    {
        $signs = $isBeforeEcho ? Str::match('~[@{]+$~D', $text) : '';

        return Escaper::value(Str::replaceEnd($signs, '', $text)).Str::replace(['@', '{'], ['&#64;', '&#123;'], $signs);
    }
}
