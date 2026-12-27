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
    private const string PATTERN = '~\{{3}[^{}]*\}{3}|\{{2}[^{}]*\}{2}|\{!![^{}]*!!\}~';

    /**
     * Create a new expression instance.
     *
     * @param  string  $text  Expression as written, with its braces.
     * @param  int  $line  Line of the file it starts on.
     * @param  Variable|null  $variable  Variable it prints, when it does nothing else.
     */
    private function __construct(
        public string $text,
        public int $line,
        public ?Variable $variable,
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
        preg_match_all(self::PATTERN, $contents, $matches, PREG_OFFSET_CAPTURE);

        $expressions = Collection::make($matches[0])
            ->map(fn (array $match): self => new self(
                text: Str::squish($match[0]),
                line: substr_count($contents, "\n", 0, $match[1]) + 1,
                variable: Variable::parse($match[0]),
            ))
            ->unique('text');

        return array_values($expressions->all());
    }
}
