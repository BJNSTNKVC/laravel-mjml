<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Css\Selectors;

use Bjnstnkvc\Mjml\Css\Selectors\Matcher;
use DOMDocument;
use DOMElement;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class MatcherTest extends TestCase
{
    /**
     * @param  list<string>  $expected
     */
    #[Test]
    #[DataProvider('selectors')]
    #[DataProvider('extras')]
    public function it_finds_the_elements_a_selector_matches(string $selector, array $expected): void
    {
        $this->assertSame($expected, $this->select($selector));
    }

    #[Test]
    #[DataProvider('mistakes')]
    #[DataProvider('unfinished')]
    public function it_finds_nothing_for_a_selector_with_a_mistake(string $selector): void
    {
        $this->assertSame([], $this->select($selector));
    }

    /**
     * Selectors with the IDs they match, as in browsers.
     *
     * @return array<string, array{string, list<string>}>
     */
    public static function selectors(): array
    {
        return [
            'tag' => ['p', ['two', 'five']],
            'tag in upper case' => ['P', ['two', 'five']],
            'class' => ['.text', ['two', 'four', 'five']],
            'class in another case' => ['.Text', []],
            'several classes' => ['.last.text', ['five']],
            'ID' => ['p#two', ['two']],
            'escaped name' => ['.t\65 xt.la\st', ['five']],
            'escaped code that is not a character' => ['.\0 , .\d800 , #four', ['four']],
            'list' => ['b, #six , b', ['three', 'six']],
            'comment' => ['b /* , p */, #six', ['three', 'six']],

            'any namespace' => ['*|b', ['three']],
            'any tag in any namespace' => ['.wide *|*', ['two', 'three', 'four', 'five', 'six']],
            'no namespace' => ['|b', []],
            'negation of no namespace' => ['b:not(|b)', ['three']],
            'unknown namespace among others' => ['b:is(v|b, .none, b)', ['three']],
            'attribute in any namespace' => ['[*|href]', ['six']],
            'attribute in no namespace' => ['[|href]', ['six']],

            'descendant' => ['div b', ['three']],
            'descendant of descendants' => ['html body div p b', ['three']],
            'child' => ['div>*', ['two', 'four', 'five', 'eight', 'nine', 'ten', 'eleven']],
            'child that is further inwards' => ['div > b', []],
            'next sibling' => ['p + span', ['four']],
            'next sibling that is further on' => ['p + p', []],
            'later sibling' => ['p ~ p', ['five']],
            'several combinators' => ['body > div p ~ p > a', ['six']],

            'attribute' => ['[href]', ['six']],
            'attribute in upper case' => ['[HREF]', ['six']],
            'whole value' => ['[title=One]', ['one']],
            'whole value in quotes' => ['[ title = "one two" ]', ['seven']],
            'whole value in single quotes' => ["[title='one-two']", ['three']],
            'word' => ['[title~=two]', ['seven']],
            'word with a space' => ['[title~="one two"]', []],
            'first word' => ['[title|=one]', ['three']],
            'start' => ['[title^=one]', ['three', 'seven']],
            'end' => ['[title$=two]', ['three', 'seven']],
            'part' => ['[title*=ne]', ['one', 'three', 'seven']],
            'no part' => ['[title*=""], [title^=""], [title$=""], [title~=""]', []],
            'brackets in a value' => ['b:not([title=")"], [title="]"])', ['three']],

            'first child' => ['div > :first-child', ['two', 'eight']],
            'last child' => ['div > :last-child', ['five', 'eleven']],
            'only child' => ['body :only-child', ['three', 'six', 'twelve', 'thirteen']],
            'position' => ['div > :nth-child(2)', ['four', 'nine']],
            'odd positions' => ['div > :nth-child(ODD)', ['two', 'five', 'eight', 'ten']],
            'even positions' => ['div > :nth-child(even)', ['four', 'nine', 'eleven']],
            'first positions' => ['div > :nth-child( -n + 2 )', ['two', 'four', 'eight', 'nine']],
            'positions from one on' => ['div > :nth-child(n+3)', ['five', 'ten', 'eleven']],
            'all positions' => ['div > p:nth-child(n)', ['two', 'five']],
            'position from the end' => ['div > :nth-last-child(2)', ['four', 'ten']],
            'position that does not exist' => ['p:nth-child(0), p:nth-child(99999999999999999999)', []],
            'first with a tag' => ['p:first-of-type', ['two']],
            'last with a tag' => ['p:last-of-type', ['five']],
            'position with a tag' => ['input:nth-of-type(2)', ['ten']],
            'position with a tag from the end' => ['input:nth-last-of-type(2)', ['nine']],

            'root' => [':root', ['html']],
            'scope' => [':scope > body', ['body']],
            'empty' => ['body :empty', ['four', 'nine', 'ten']],
            'link' => ['a:link', ['six']],
            'checked' => [':checked', ['nine', 'thirteen']],
            'disabled' => [':disabled', ['ten', 'twelve', 'thirteen']],
            'enabled' => [':enabled', ['nine', 'eleven']],
            'language' => ['div :lang(de)', ['five', 'six']],
            'language further outwards' => ['b:lang(EN)', ['three']],
            'state' => ['a:hover, b:focus', []],
            'negation of a state' => ['a:not(:hover)', ['six', 'eight']],
            'pseudo-element' => ['p::before, p:after, b', ['three']],

            'any of a list' => ['div > :is(p, .last, a)', ['two', 'five', 'eight']],
            'any of a list with descendants' => [':where(.wide b, .none a)', ['three']],
            'any of nothing' => ['p:is()', []],
            'any of a list with mistakes' => ['p:is(!!, ::before, .last)', ['five']],
            'negation' => ['p:not(.last)', ['two']],
            'negation of a list' => ['div > :not(p, input, .text)', ['eight', 'eleven']],
            'negation of descendants' => ['a:not(.wide a)', ['eight']],
            'negation of children' => ['.text:not(div > p)', ['four']],
            'negation of siblings' => ['p:not(p ~ p), input:not(a + input)', ['two', 'ten']],
            'negation of a negation' => ['p:not(:not(.last))', ['five']],
            'negation of a list of descendants' => ['b:not(.box > b, span b)', ['three']],

            'element inside' => ['div:has(b)', ['one']],
            'element in any depth inside' => ['body :has(option)', ['seven', 'eleven', 'twelve']],
            'child inside' => ['p:has(> a)', ['five']],
            'child that is further inside' => ['div:has(> b)', []],
            'element after it' => ['p:has(+ span)', ['two']],
            'element further on' => ['.text:has(~ .last)', ['two', 'four']],
            'several elements inside' => ['div:has(p > b):has(a)', ['one']],
            'any element of a list inside' => ['p:has(b, > a)', ['two', 'five']],
            'no element inside' => ['p:not(:has(a))', ['two']],
            'element of an element with another inside' => ['div:has(input) > a', ['eight']],

            'first with a class of any tag' => ['.text:first-of-type', ['two', 'four']],
            'last with a class of any tag' => ['.text:last-of-type', ['four', 'five']],
            'only with a class of any tag' => ['.text:only-of-type', ['four']],
            'any only one of its tag' => ['div > :only-of-type', ['four', 'eight', 'eleven']],
            'any position with a tag' => ['div > :nth-of-type(2)', ['five', 'ten']],
            'any position with a tag from the end' => ['.wide > :nth-last-of-type(2)', ['two']],
            'negation of the first of any tag' => ['div > :not(:first-of-type)', ['five', 'ten']],

            'position among some' => [':nth-child(2 of .text)', ['four']],
            'position among some from the end' => [':nth-last-child(1 of p, span)', ['five']],
            'odd positions among some' => ['div > :nth-child(odd of input, select)', ['nine', 'eleven']],
            'position among some that it is not one of' => ['a:nth-child(1 of input)', []],
            'position among descendants' => [':nth-child(1 of .wide .last)', ['five']],

            'value in any case' => ['[title="one" i]', ['one']],
            'value with an accent in another case' => ['[title="É" i]', []],
            'value in any case without quotes' => ['[title^=ONE I]', ['one', 'three', 'seven']],
            'value that has no case' => ['[align=center]', ['seven']],
            'value of a type' => ['input[type="CHECKBOX"]', ['nine']],

            'any link' => [':any-link', ['six']],
            'left to right' => ['body :dir(ltr):is(a, b)', ['six', 'eight']],
            'right to left' => [':dir(RTL)', ['one', 'two', 'three', 'four']],
            'unknown direction' => ['p:dir(up)', []],
        ];
    }

    /**
     * Selectors that browsers know in part, with the IDs.
     *
     * @return array<string, array{string, list<string>}>
     */
    public static function extras(): array
    {
        return [
            'ID that starts with a number' => ['#1, b', ['three']],
            'value that is a number' => ['[title=1], b', ['three']],
            'language in quotes' => ['p:lang("de-at")', ['five']],
            'several languages' => ['p:lang(de, en)', ['two', 'five']],
            'position far away' => ['p:nth-child(-n+99999999999999999999)', ['two', 'five']],
            'value in the same case' => ['[align=center s], [align=CENTER s]', ['seven']],
        ];
    }

    /**
     * Selectors browsers refuse too.
     *
     * @return array<string, array{string}>
     */
    public static function mistakes(): array
    {
        return [
            'nothing' => [''],
            'unknown namespace' => ['v|b'],
            'unknown namespace of any tag' => ['svg|*'],
            'unknown namespace in a list' => ['b, v|b'],
            'unknown namespace in a negation' => ['b:not(v|b)'],
            'unknown namespace of an attribute' => ['[v|title]'],
            'unknown character' => ['b!!'],
            'class without a name' => ['b.'],
            'class that starts with a number' => ['b, .1a'],
            'tag after a class' => ['.text*'],
            'nothing after a comma' => ['b,'],
            'nothing after a combinator' => ['b >'],
            'nothing before a combinator' => ['> b'],
            'two combinators' => ['p > > b'],
            'attribute with an unknown operator' => ['[title!=a]'],
            'attribute with several words' => ['[title=one two]'],
            'unknown pseudo-class' => ['b:nope'],
            'unknown pseudo-class with an argument' => ['b:nope(1)'],
            'something after a pseudo-element' => ['b, p::before b'],
            'negation of nothing' => ['b:not()'],
            'negation of a list with a mistake' => ['b:not(p, !!)'],
            'negation of a pseudo-element' => ['b:not(::before)'],
            'position that is not a number' => ['b:nth-child(one)'],
            'position without a number' => ['b:nth-child()'],
            'language that is not a name' => ['b:lang(1)'],
            'nothing inside' => ['p:has()'],
            'mistake inside' => ['p:has(b, !!)'],
            'position among nothing' => ['p:nth-child(1 of )'],
            'position among some with a mistake' => ['p:nth-child(1 of p, !!)'],
            'position with a tag among some' => ['p:nth-of-type(1 of p)'],
            'direction that is not a name' => ['p:dir(1)'],
        ];
    }

    /**
     * Selectors browsers add the missing bracket to.
     *
     * @return array<string, array{string}>
     */
    public static function unfinished(): array
    {
        return [
            'attribute without an end' => ['[title'],
            'argument without an end' => ['b:not(p'],
        ];
    }

    /**
     * IDs of the elements a selector matches.
     *
     * @return array<int, string>
     */
    private function select(string $selector): array
    {
        $document = new DOMDocument;
        $document->load(__DIR__.'/../../../Fixtures/selectors.html');

        $nodes = iterator_to_array($document->getElementsByTagName('*'), false);

        return Collection::make((new Matcher($nodes))->select($selector))
            ->map(fn (DOMElement $node): string => $node->getAttribute('id'))
            ->values()
            ->all();
    }
}
