<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\Integration;

use Bjnstnkvc\Mjml\Css\Selectors\Matcher;
use DOMDocument;
use DOMXPath;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\CssSelector\CssSelectorConverter;

class SymfonySelectorsTest extends TestCase
{
    #[Test]
    #[DataProvider('selectors')]
    public function it_matches_the_same_elements_as_symfony(string $selector): void
    {
        $document = new DOMDocument;
        $document->load(__DIR__.'/../../Fixtures/selectors.html');

        $path = (new CssSelectorConverter)->toXPath($selector);
        $expected = iterator_to_array((new DOMXPath($document))->query($path, $document) ?: []);
        $nodes = array_values(iterator_to_array($document->getElementsByTagName('*')));

        $this->assertNotEmpty($expected);
        $this->assertSame($expected, (new Matcher($nodes))->select($selector));
    }

    /**
     * Ordinary selectors.
     *
     * @return array<int, array{string}>
     */
    public static function selectors(): array
    {
        return [
            ['*'],
            ['p'],
            ['.text'],
            ['#two'],
            ['p.text.last#five'],
            ['b, a, .text'],
            ['div p'],
            ['div > p'],
            ['p + span'],
            ['p ~ p'],
            ['body div > p ~ p a'],
            ['[title]'],
            ['[title="one two"]'],
            ['[title~="two"]'],
            ['[title|="one"]'],
            ['[title^="one"]'],
            ['[title$="two"]'],
            ['[title*="ne"]'],
            ['div :first-child'],
            ['div :last-child'],
            ['div :only-child'],
            ['div :nth-child(2n+1)'],
            ['div :nth-child(-n+2)'],
            ['div :nth-last-child(2)'],
            ['p:first-of-type'],
            ['p:last-of-type'],
            ['input:nth-of-type(2)'],
            ['input:nth-last-of-type(2)'],
            ['body :empty'],
            ['p:not(.last)'],
            ['div > :is(p, .box > a)'],
            [':where(.wide) b'],
            [':root > body'],
            [':checked'],
            ['a:link'],
            ['b:lang(en)'],
        ];
    }
}
