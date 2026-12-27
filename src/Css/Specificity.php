<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Css;

use Illuminate\Support\Str;

class Specificity
{
    /**
     * Pattern of a name in a selector.
     */
    private const string NAME = '(?:[\w-]|[^\x00-\x7F]|\\\\.)++';

    /**
     * Create a new specificity.
     *
     * @param  int  $ids  Number of IDs.
     * @param  int  $classes  Number of classes and attributes.
     * @param  int  $tags  Number of tags and pseudo-classes.
     */
    private function __construct(
        public readonly int $ids,
        public readonly int $classes,
        public readonly int $tags,
    ) {
        //
    }

    /**
     * Read how specific a selector is, as MJML does.
     */
    public static function of(string $selector): self
    {
        $name = self::NAME;

        // The values of attributes and the arguments of pseudo-classes can look like
        // selectors of their own. We will take them out before counting, except for
        // those of ":not", as what it excludes adds to how specific it is.
        $plain = (string) Str::replaceMatches(
            ['~\[[^]]*]~', '~(:(?!not\()[\w-]+)'.Syntax::ARGUMENTS.'~i', '~:not\(~i'],
            ['[]', '$1', '('],
            $selector,
        );

        return new self(
            Str::matchAll("~#{$name}~", $plain)->count(),
            Str::matchAll("~\.{$name}|\[~", $plain)->count(),
            Str::matchAll("~[.#]{$name}(*SKIP)(*FAIL)|{$name}~", $plain)->count(),
        );
    }

    /**
     * Numbers to compare, most important first.
     *
     * @return array{int, int, int}
     */
    public function toArray(): array
    {
        return [$this->ids, $this->classes, $this->tags];
    }
}
