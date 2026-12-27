<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Css;

use Illuminate\Support\Str;

class Rule
{
    /**
     * Pattern of a rule, or of an at-rule with everything in it.
     */
    private const string PATTERN = <<<'REGEX'
        ~
            (?(DEFINE)
                (?<string>"(?:\\.|[^"\\])*+"|'(?:\\.|[^'\\])*+')
                (?<brackets>\((?:(?&string)|[^()"']++|(?&brackets))*+\))
                (?<block>\{(?:(?&string)|[^{}"']++|(?&block)|["'])*+})
            )
            @(?:(?&string)|(?&brackets)|[^{};"'(])*+(?:;|(?&block))
            | (?<selectors>[^\s{}"'@;](?:(?&string)|[^{}"';])*+)(?<declarations>(?&block))
        ~xs
        REGEX;

    /**
     * Pattern of the states of a link, which MJML doesn't inline.
     */
    private const string STATE = '~(?<!\():(?:active|focus|hover|link|visited)(?![\w-])~i';

    /**
     * Create a new rule.
     *
     * @param  string  $selector  Selector of the elements it is for.
     * @param  list<Declaration>  $declarations  Declarations for those elements.
     */
    private function __construct(
        public readonly string $selector,
        public readonly array $declarations,
    ) {
        //
    }

    /**
     * Read the rules of a stylesheet, one for each selector.
     *
     * @return list<self>
     */
    public static function parse(string $css): array
    {
        preg_match_all(self::PATTERN, Syntax::withoutComments($css), $matches, PREG_SET_ORDER);

        $rules = [];

        foreach ($matches as $order => $match) {
            $declarations = Str::unwrap($match['declarations'] ?? '', '{', '}');

            foreach (Syntax::split($match['selectors'] ?? '', ',') as $selector) {
                if (Str::isMatch(self::STATE, $selector)) {
                    continue;
                }

                $rules[] = new self($selector, Declaration::ofRule($declarations, Specificity::of($selector), $order));
            }
        }

        return $rules;
    }
}
