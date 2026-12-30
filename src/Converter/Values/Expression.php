<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Values;

use Bjnstnkvc\Mjml\Converter\Translation\Script;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

readonly class Expression
{
    /**
     * Pattern of what Blade and other template languages fill in.
     */
    private const string PATTERN = '~\{{3}[^{}]*\}{3}|\{{2}[^{}]*\}{2}|\{!![^{}]*!!\}~';

    /**
     * Create a new expression instance.
     *
     * @param  string  $source  Expression as written.
     * @param  string  $text  Expression on a single line.
     * @param  int  $line  Line of the file it starts on.
     * @param  Variable|null  $variable  Variable it prints, when it does nothing else.
     */
    private function __construct(
        public string $source,
        public string $text,
        public int $line,
        public ?Variable $variable,
    ) {
        //
    }

    /**
     * Create an expression that was found in a file.
     *
     * @param  int  $offset  Number of bytes in front of it.
     */
    public static function at(string $contents, string $source, int $offset): self
    {
        $spaces = strspn($source, " \t\r\n\f");
        $before = substr($contents, 0, $offset + $spaces);

        return new self(
            source: $source,
            text: Str::squish($source),
            line: Str::substrCount($before, "\n") + Str::substrCount($before, Script::LINE) + 1,
            variable: Variable::parse($source),
        );
    }

    /**
     * Find the different expressions in a file.
     *
     * @return list<self>
     */
    public static function all(string $contents): array
    {
        preg_match_all(self::PATTERN, $contents, $matches, PREG_OFFSET_CAPTURE);

        $expressions = Collection::make($matches[0])
            ->map(fn (array $match): self => self::at($contents, $match[0], $match[1]))
            ->unique('text');

        return array_values($expressions->all());
    }

    /**
     * Copy the expression with another text.
     */
    public function withText(string $text): self
    {
        return new self($text, Str::squish($text), $this->line, $this->variable);
    }
}
