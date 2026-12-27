<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Values;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;

readonly class Expression
{
    /**
     * Pattern of what Blade and other template languages fill in.
     */
    private const string PATTERN = '~\{{2,}[^{}]*\}{2,}|\{!![^{}]*!!\}~';

    /**
     * Create a new expression instance.
     *
     * @param  string  $text  Expression as written, with its braces.
     * @param  int  $line  Line of the file it is on.
     */
    private function __construct(
        public string $text,
        public int $line,
    ) {
        //
    }

    /**
     * Find the different expressions in a file.
     *
     * @return list<self>
     */
    public static function all(string $contents): array
    {
        $expressions = Str::of($contents)
            ->explode("\n")
            ->flatMap(fn (string $line, int $index): array => self::on($line, $index + 1))
            ->unique('text');

        return array_values($expressions->all());
    }

    /**
     * Find the expressions on a line.
     *
     * @return array<int, self>
     */
    private static function on(string $contents, int $line): array
    {
        /** @var Collection<int, string> $texts */
        $texts = Str::matchAll(self::PATTERN, $contents);

        return $texts->map(fn (string $text): self => new self($text, $line))->all();
    }
}
