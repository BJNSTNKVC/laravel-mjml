<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Css\Selectors;

use Bjnstnkvc\Mjml\Css\Selectors\Conditions\AttributeCondition;
use Bjnstnkvc\Mjml\Css\Selectors\Conditions\Condition;
use Bjnstnkvc\Mjml\Css\Selectors\Conditions\DirectionCondition;
use Bjnstnkvc\Mjml\Css\Selectors\Conditions\LanguageCondition;
use Bjnstnkvc\Mjml\Css\Selectors\Conditions\NeverCondition;
use Bjnstnkvc\Mjml\Css\Selectors\Conditions\PositionCondition;
use Bjnstnkvc\Mjml\Css\Selectors\Conditions\RelativeCondition;
use Bjnstnkvc\Mjml\Css\Selectors\Conditions\SelectorCondition;
use Bjnstnkvc\Mjml\Css\Selectors\Enums\Combinator;
use Bjnstnkvc\Mjml\Css\Selectors\Enums\Operator;
use Bjnstnkvc\Mjml\Css\Selectors\Enums\PseudoClass;
use Bjnstnkvc\Mjml\Css\Syntax;
use Bjnstnkvc\Mjml\Enums\Direction;
use Bjnstnkvc\Mjml\Exceptions\InvalidSelector;
use Bjnstnkvc\Mjml\Helpers\Html;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Parser
{
    /**
     * Pattern of a character in a name.
     */
    private const string CHARACTER = '(?:[\w-]|[^\x00-\x7F]|\\\\(?:[0-9a-f]{1,6}\s?|[^0-9a-f\n]))';

    /**
     * Pattern of a name.
     */
    private const string NAME = '(?:(?!-?\d|-(?!'.self::CHARACTER.'))'.self::CHARACTER.'++)';

    /**
     * Pattern of a namespace, up to the name after it.
     */
    private const string NAMESPACE = '(?:(?<namespace>'.self::NAME.'|\*|)\|(?!=))?';

    /**
     * Pattern of a tag.
     */
    private const string TAG = '~\G'.self::NAMESPACE.'(?<tag>'.self::NAME.'|\*)~i';

    /**
     * Pattern of a class or an ID.
     */
    private const string SHORTHAND = '~\G(?:\.(?<class>'.self::NAME.')|#(?<id>'.self::CHARACTER.'++))~i';

    /**
     * Pattern of an attribute, with the value to compare.
     */
    private const string ATTRIBUTE = '~\G\[\s*'.self::NAMESPACE.'(?<name>'.self::NAME.')\s*'
        .'(?:(?<operator>[\~|^$*]?=)\s*(?:(?<string>'.Syntax::STRING.')|(?<word>'.self::NAME.'|\d++))\s*(?<case>[is])?\s*)?]~is';

    /**
     * Pattern of a pseudo-class or a pseudo-element.
     */
    private const string PSEUDO = '~\G(?<colons>::?)(?<name>'.self::NAME.')(?<arguments>'.Syntax::ARGUMENTS.')?~is';

    /**
     * Pattern of what goes between two compounds.
     */
    private const string COMBINATOR = '~\G(?:\s*([>+\~])\s*|\s+)~';

    /**
     * Pattern of a series, with the selectors it is for.
     */
    private const string SERIES = '~^(?<series>.+?)\s+of(?![\w-])\s*(?<selectors>.+)$~Dis';

    /**
     * Attributes with values browsers read in any case.
     */
    private const array ANY_CASE = [
        'accept', 'accept-charset', 'align', 'alink', 'axis', 'bgcolor', 'charset', 'checked', 'clear', 'codetype', 'color',
        'compact', 'declare', 'defer', 'dir', 'direction', 'disabled', 'enctype', 'face', 'frame', 'hreflang', 'http-equiv',
        'lang', 'language', 'link', 'media', 'method', 'multiple', 'nohref', 'noresize', 'noshade', 'nowrap', 'readonly',
        'rel', 'rev', 'rules', 'scope', 'scrolling', 'selected', 'shape', 'target', 'text', 'type', 'valign', 'valuetype',
        'vlink',
    ];

    /**
     * Pseudo-elements that can have a single colon.
     */
    private const array ELEMENTS = ['after', 'before', 'first-letter', 'first-line'];

    /**
     * States no element of an email is in.
     */
    private const array STATES = ['active', 'focus', 'focus-visible', 'focus-within', 'hover', 'target', 'visited'];

    /**
     * Pseudo-classes that are short for others.
     */
    private const array SHORT = [
        'first-child' => ['nth-child'],
        'last-child' => ['nth-last-child'],
        'only-child' => ['nth-child', 'nth-last-child'],
        'first-of-type' => ['nth-of-type'],
        'last-of-type' => ['nth-last-of-type'],
        'only-of-type' => ['nth-of-type', 'nth-last-of-type'],
    ];

    /**
     * Position of the next character to read.
     */
    private int $position = 0;

    /**
     * Create a new parser.
     *
     * @param  string  $selector  Selector as written.
     * @param  bool  $nested  Whether it is an argument of another one.
     */
    private function __construct(
        private readonly string $selector,
        private readonly bool $nested,
    ) {
        //
    }

    /**
     * Read a list of selectors.
     *
     * @return array<int, Selector>
     */
    public static function parse(string $selectors, bool $nested = false, bool $relative = false): array
    {
        return Collection::make(Syntax::pieces(Syntax::withoutComments($selectors), ','))
            ->map(fn (string $selector): Selector => (new self($selector, $nested))->selector($relative))
            ->all();
    }

    /**
     * Read a selector up to its end.
     */
    private function selector(bool $relative): Selector
    {
        $first = $relative ? $this->read(self::COMBINATOR) : null;
        $compounds = [$this->compound(Combinator::from($first[1] ?? ' '))];

        while (($match = $this->read(self::COMBINATOR)) !== null) {
            $compounds[] = $this->compound(Combinator::from($match[1] ?? ' '));
        }

        if ($this->position < strlen($this->selector)) {
            $this->fail();
        }

        return new Selector($compounds);
    }

    /**
     * Read everything a single element has to meet.
     */
    private function compound(Combinator $combinator): Compound
    {
        $start = $this->position;
        $match = $this->read(self::TAG);

        $tag = Str::lower(self::unescape($match['tag'] ?? '*'));
        $conditions = $this->inNamespace($match['namespace'] ?? '*') ? [] : [new NeverCondition];

        while (($added = $this->shorthand() ?? $this->attribute() ?? $this->pseudo()) !== null) {
            $conditions = [...$conditions, ...$added];
        }

        if ($this->position === $start) {
            $this->fail();
        }

        return new Compound($combinator, $tag, $conditions);
    }

    /**
     * Whether a namespace includes the tags of an email.
     */
    private function inNamespace(string $namespace): bool
    {
        if (! in_array($namespace, ['', '*'], true)) {
            $this->fail();
        }

        return $namespace === '*';
    }

    /**
     * Read a class or an ID.
     *
     * @return array<int, Condition>|null
     */
    private function shorthand(): ?array
    {
        $match = $this->read(self::SHORTHAND);

        if ($match === null) {
            return null;
        }

        return isset($match['class'])
            ? [new AttributeCondition('class', Operator::HasWord, self::unescape($match['class']))]
            : [new AttributeCondition('id', Operator::Equals, self::unescape($match['id'] ?? ''))];
    }

    /**
     * Read an attribute.
     *
     * @return array<int, Condition>|null
     */
    private function attribute(): ?array
    {
        $match = $this->read(self::ATTRIBUTE);

        if ($match === null) {
            return null;
        }

        $this->inNamespace($match['namespace'] ?? '*');

        $name = Str::lower(self::unescape($match['name'] ?? ''));
        $operator = Operator::tryFrom($match['operator'] ?? '');
        $value = isset($match['string']) ? Str::substr($match['string'], 1, -1) : $match['word'] ?? '';

        $ignoresCase = match (Str::lower($match['case'] ?? '')) {
            'i' => true,
            's' => false,
            default => in_array($name, self::ANY_CASE, true),
        };

        return [new AttributeCondition($name, $operator, self::unescape($value), $ignoresCase)];
    }

    /**
     * Read a pseudo-class or a pseudo-element.
     *
     * @return array<int, Condition>|null
     */
    private function pseudo(): ?array
    {
        $match = $this->read(self::PSEUDO);

        if ($match === null) {
            return null;
        }

        $name = Str::lower(self::unescape($match['name'] ?? ''));

        if ($match['colons'] === '::' || in_array($name, self::ELEMENTS, true)) {
            $isLast = $this->position === strlen($this->selector);

            return $isLast && ! $this->nested ? [new NeverCondition] : $this->fail();
        }

        if (isset($match['arguments'])) {
            $arguments = Str::of($match['arguments'])->unwrap('(', ')')->trim(Html::SPACES)->toString();

            return [$this->pseudoFunction($name, $arguments)];
        }

        return $this->pseudoClass($name);
    }

    /**
     * Conditions of a pseudo-class without arguments.
     *
     * @return array<int, Condition>
     */
    private function pseudoClass(string $name): array
    {
        if (in_array($name, self::STATES, true)) {
            return [new NeverCondition];
        }

        if (isset(self::SHORT[$name])) {
            return Collection::make(self::SHORT[$name])
                ->map(fn (string $function): Condition => $this->pseudoFunction($function, '1'))
                ->all();
        }

        return [PseudoClass::tryFrom($name) ?? $this->fail()];
    }

    /**
     * Condition of a pseudo-class with arguments.
     */
    private function pseudoFunction(string $name, string $arguments): Condition
    {
        return match ($name) {
            'is', 'where' => new SelectorCondition(self::parseForgiving($arguments)),
            'not' => new SelectorCondition(self::parse($arguments, true), negated: true),
            'has' => new RelativeCondition(self::parse($arguments, nested: true, relative: true)),
            'nth-child' => self::childPosition($arguments, fromEnd: false),
            'nth-last-child' => self::childPosition($arguments, fromEnd: true),
            'nth-of-type' => new PositionCondition(Series::parse($arguments), ofType: true),
            'nth-last-of-type' => new PositionCondition(Series::parse($arguments), fromEnd: true, ofType: true),
            'lang' => new LanguageCondition($this->languages($arguments)),
            'dir' => $this->direction($arguments),
            default => $this->fail(),
        };
    }

    /**
     * Read the selectors of a list without a mistake.
     *
     * @return array<int, Selector>
     */
    private static function parseForgiving(string $selectors): array
    {
        $parsed = [];

        foreach (Syntax::pieces($selectors, ',') as $selector) {
            try {
                $parsed = [...$parsed, ...self::parse($selector, true)];
            } catch (InvalidSelector) {
                continue;
            }
        }

        return $parsed;
    }

    /**
     * Condition for a position among all children, or some.
     */
    private static function childPosition(string $arguments, bool $fromEnd): PositionCondition
    {
        if (preg_match(self::SERIES, $arguments, $match) !== 1) {
            return new PositionCondition(Series::parse($arguments), $fromEnd);
        }

        $selectors = self::parse($match['selectors'], nested: true);

        return new PositionCondition(Series::parse($match['series']), $fromEnd, selectors: $selectors);
    }

    /**
     * Condition for the direction of text.
     */
    private function direction(string $direction): Condition
    {
        if (! Str::isMatch('~^'.self::NAME.'$~Di', $direction)) {
            $this->fail();
        }

        $direction = Direction::tryFrom(Str::lower($direction));

        return $direction === null ? new NeverCondition : new DirectionCondition($direction);
    }

    /**
     * Read a list of languages.
     *
     * @return array<int, string>
     */
    private function languages(string $languages): array
    {
        return Collection::make(Syntax::pieces($languages, ','))
            ->map(function (string $language): string {
                if (preg_match('~^(?:(?<string>'.Syntax::STRING.')|(?<name>'.self::NAME.'))$~Dis', $language, $match) !== 1) {
                    $this->fail();
                }

                return Str::lower(self::unescape($match['name'] ?? Str::substr($match['string'], 1, -1)));
            })
            ->all();
    }

    /**
     * Read what a pattern matches at the current position.
     *
     * @return array<array-key, string|null>|null
     */
    private function read(string $pattern): ?array
    {
        if (preg_match($pattern, $this->selector, $match, PREG_UNMATCHED_AS_NULL, $this->position) !== 1) {
            return null;
        }

        $this->position += strlen((string) $match[0]);

        return $match;
    }

    /**
     * Fill in the escaped characters of a name or string.
     */
    private static function unescape(string $text): string
    {
        return (string) preg_replace_callback(
            '~\\\\(?:(?<code>[0-9a-f]{1,6})\s?|\n|(?<character>.))~is',
            function (array $match): string {
                if (($match['code'] ?? '') === '') {
                    return $match['character'] ?? '';
                }

                return mb_chr((int) hexdec($match['code']), 'UTF-8') ?: "\u{FFFD}";
            },
            $text,
        );
    }

    /**
     * Stop at a mistake.
     */
    private function fail(): never
    {
        throw new InvalidSelector($this->selector);
    }
}
