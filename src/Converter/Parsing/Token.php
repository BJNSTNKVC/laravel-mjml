<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Parsing;

use Bjnstnkvc\Mjml\Converter\Translation\Script;
use Bjnstnkvc\Mjml\Exceptions\InvalidMjml;
use Illuminate\Support\Str;

readonly class Token
{
    /**
     * Pattern of an attribute.
     */
    private const string ATTRIBUTE = '[^\s/>][^\s/>=]*+(?:\s*+=\s*+(?:"[^"]*+"|\'[^\']*+\'|(?!["\'])[^\s>]*+)|(?!\s*+=))';

    /**
     * Pattern of the parts a file consists of.
     */
    private const string PATTERN = '~<!--(?:-?>|(?<comment>(?:[^-]++|-(?!->))*+)(?:-->|\z))'
        .'|<!\[CDATA\[(?<cdata>(?:[^]]++|](?!]>))*+)(?:]]>|\z)'
        .'|</\s*+(?<closed>[a-z][^\s>]*+)[^>]*+(?:>|\z)'
        .'|<[!?/][^>]*+(?:>|\z)'
        .'|<(?<opened>(?<raw>(?:script|style|textarea|title)(?=[\s/>]))|[a-z][^\s/>]*+)'
        .'(?<attributes>(?:'.self::ATTRIBUTE.'|\s++|/(?!\s*+>))*+)'
        .'(?:(?<empty>/\s*+>)|>(?(<raw>)(?<code>(?:[^<]++|<(?!/\g{raw}[\s>]))*+)))'
        .'|(?<text>(?:[^<]++|<(?![a-z!?/]))++)'
        .'|(?<unfinished><[\s\S]*+)~i';

    /**
     * Pattern of an attribute, by its name and value.
     */
    private const string NAMED = '~\G[\s/]*+(?<name>[^\s/>][^\s/>=]*+)(?:\s*+=\s*+(?:"(?<double>[^"]*+)"|\'(?<single>[^\']*+)\'|(?<bare>[^\s>]*+)))?+~';

    /**
     * Create a new token instance.
     *
     * @param  string  $source  Token as written.
     * @param  int  $line  Line of the file it starts on.
     * @param  string|null  $opened  Tag it opens, in lower case.
     * @param  string|null  $closed  Tag it closes, in lower case.
     * @param  string|null  $comment  Text between the marks of a comment.
     * @param  string|null  $text  Text outside of any tag.
     * @param  string  $code  Contents of a tag that holds no others.
     * @param  bool  $isEmpty  Whether the tag closes itself.
     * @param  string  $attributes  Attributes as written.
     */
    private function __construct(
        public string $source,
        public int $line,
        public ?string $opened,
        public ?string $closed,
        public ?string $comment,
        public ?string $text,
        public string $code,
        public bool $isEmpty,
        private string $attributes,
    ) {
        //
    }

    /**
     * Read the tokens of a file.
     *
     * @return list<self>
     */
    public static function all(string $mjml): array
    {
        if (preg_match_all(self::PATTERN, $mjml, $matches, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL) === false) {
            throw InvalidMjml::unreadable();
        }

        $tokens = [];
        $line = 1;

        foreach ($matches as $match) {
            if (isset($match['unfinished'])) {
                throw InvalidMjml::unfinishedTag($line);
            }

            $token = self::from($match, $line);

            $tokens[] = $token;
            $line += Str::substrCount($token->source, "\n") + Str::substrCount($token->source, Script::LINE);
        }

        return $tokens;
    }

    /**
     * Create a token from what the pattern matched.
     *
     * @param  array<array-key, string|null>  $match
     */
    private static function from(array $match, int $line): self
    {
        return new self(
            source: (string) $match[0],
            line: $line,
            opened: isset($match['opened']) ? Str::lower($match['opened']) : null,
            closed: isset($match['closed']) ? Str::lower($match['closed']) : null,
            comment: $match['comment'] ?? null,
            text: $match['text'] ?? $match['cdata'] ?? null,
            code: $match['code'] ?? '',
            isEmpty: isset($match['empty']),
            attributes: $match['attributes'] ?? '',
        );
    }

    /**
     * Values of the attributes as written, by name.
     *
     * @return array<array-key, string>
     */
    public function attributes(): array
    {
        preg_match_all(self::NAMED, $this->attributes, $matches, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);

        $attributes = [];

        foreach ($matches as $match) {
            $attributes[(string) $match['name']] ??= $match['double'] ?? $match['single'] ?? $match['bare'] ?? '';
        }

        return $attributes;
    }
}
