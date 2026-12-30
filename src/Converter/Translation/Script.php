<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Syntax;
use Bjnstnkvc\Mjml\Converter\Values\Expression;
use Bjnstnkvc\Mjml\Exceptions\InvalidMjml;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

readonly class Script
{
    /**
     * Character that stands for a line break in an expression.
     */
    public const string LINE = "\u{FDD2}";

    /**
     * Pattern of a mark, which stands for an expression.
     */
    private const string MARK = "\u{FDD0}(?<mark>\\d+)\u{FDD1}(?:\u{FDD2})*+";

    /**
     * Create a new script instance.
     *
     * @param  string  $contents  Contents of a file, with a mark for each expression.
     * @param  list<Expression>  $expressions  Expressions by their mark.
     */
    private function __construct(
        public string $contents,
        public array $expressions,
    ) {
        //
    }

    /**
     * Read the expressions of a file.
     */
    public static function read(string $contents, Syntax $syntax): self
    {
        // Expressions can hold quotes, brackets and even whole tags, which would make
        // the parser read the wrong ones. It gets marks in their place, made of the
        // characters that Unicode sets aside for use inside of a program only.
        $source = Str::remove(["\u{FDD0}", "\u{FDD1}", self::LINE], $contents);

        if (preg_match_all($syntax->pattern(), $source, $matches, PREG_OFFSET_CAPTURE) === false) {
            throw InvalidMjml::unreadable();
        }

        $marked = '';
        $end = 0;

        foreach ($matches[0] as $mark => [$text, $offset]) {
            $lines = Str::repeat(self::LINE, Str::substrCount($text, "\n"));

            $marked .= substr($source, $end, $offset - $end).self::mark($mark).$lines;
            $end = $offset + strlen($text);
        }

        $expressions = Arr::map($matches[0], fn (array $match): Expression => Expression::at($source, $match[0], $match[1]));

        return new self($marked.substr($source, $end), array_values($expressions));
    }

    /**
     * Put the expressions back in place of their marks.
     */
    public function restore(string $contents): string
    {
        return Collection::make($this->split($contents))
            ->map(fn (int|string $part): string => is_int($part) ? $this->expressions[$part]->source : $part)
            ->implode('');
    }

    /**
     * Split contents into texts and marks.
     *
     * @return list<int|string>
     */
    public function split(string $contents): array
    {
        $parts = preg_split('~'.self::MARK.'~', $contents, flags: PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $split = [];

        foreach ($parts as $index => $part) {
            $split[] = $index % 2 === 1 ? (int) $part : $part;
        }

        return array_values(Arr::where($split, fn (int|string $part): bool => $part !== ''));
    }

    /**
     * Marks in contents.
     *
     * @return list<int>
     */
    public function marks(string $contents): array
    {
        return array_values(array_filter($this->split($contents), is_int(...)));
    }

    /**
     * Write the mark of an expression.
     */
    public static function mark(int $mark): string
    {
        return "\u{FDD0}{$mark}\u{FDD1}";
    }

    /**
     * Whether contents have a mark in them.
     */
    public static function isIn(string $contents): bool
    {
        return Str::contains($contents, "\u{FDD0}");
    }
}
