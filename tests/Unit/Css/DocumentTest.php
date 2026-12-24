<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Css;

use Bjnstnkvc\Mjml\Css\Document;
use Bjnstnkvc\Mjml\Css\Element;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class DocumentTest extends TestCase
{
    /**
     * @param  list<string>  $expected
     */
    #[Test]
    #[DataProvider('selectors')]
    public function it_finds_the_elements_a_selector_matches(string $html, string $selector, array $expected): void
    {
        $ids = Collection::make((new Document($html))->select($selector))
            ->map(fn (Element $element): string => $element->attributes()['id'] ?? $element->name)
            ->all();

        $this->assertSame($expected, $ids);
    }

    #[Test]
    #[DataProvider('markup')]
    public function it_leaves_elements_that_are_not_changed_as_they_are(string $html): void
    {
        $this->assertSame($html, (new Document($html))->toHtml());
    }

    #[Test]
    #[DataProvider('attributes')]
    public function it_gives_attributes_to_the_elements_a_selector_matches(string $html, string $selector, string $name, string $value, string $expected): void
    {
        $document = new Document($html);
        $document->set($selector, $name, $value);

        $this->assertSame($expected, $document->toHtml());
    }

    #[Test]
    public function it_finds_elements_by_the_attributes_they_were_given(): void
    {
        $document = new Document('<p class="a"></p>');
        $document->set('p', 'Class', 'b');
        $document->set('.b', 'data-id', '1');
        $document->set('.a', 'data-id', '2');

        $this->assertSame('<p Class="b" data-id="1"></p>', $document->toHtml());
    }

    /**
     * Markup, a selector and the IDs or tags it matches.
     *
     * @return array<string, array{string, string, list<string>}>
     */
    public static function selectors(): array
    {
        $table = '<table id="t"><tr id="one"><th>1<td id="a">2<tr id="two"><td id="b">3</table>';

        return [
            'class among others' => ["<p id=\"a\" class=\"one\n two\"></p><p class=\"twofold\"></p>", '.two', ['a']],
            'upper case' => ['<P ID="a"></P>', 'p#a', ['a']],
            'attribute with entities' => ['<p id="a" title="John &amp; Jane"></p>', '[title="John & Jane"]', ['a']],
            'attribute without quotes' => ['<p id=a title=John></p>', '[title=John]', ['a']],
            'child' => ['<div><p id="a"><b><p id="b"></p></b></p></div>', 'div > p', ['a']],
            'after a tag without contents' => ['<div><br><img src="a.png"><p id="a"></p></div>', 'div > img + p', ['a']],
            'paragraphs without an end' => ['<div><p id="a">1<p id="b">2<div id="c"></div></div>', 'div > *', ['a', 'b', 'c']],
            'items without an end' => ['<ul><li id="a">1<li id="b">2</ul>', 'li + li', ['b']],
            'cells without an end' => [$table, 'th + td', ['a']],
            'rows without an end' => [$table, 'table > tr:last-child > td', ['b']],
            'closing tag without a start' => ['<div></p></b><p id="a"></p></div>', 'div > p', ['a']],
            'tags left open' => ['<div><b><i></div><p id="a"></p>', 'div + p', ['a']],
            'inside a comment' => ['<!-- <p id="a"></p> --><p id="b"></p>', 'p', ['b']],
            'only for Outlook' => ['<!--[if mso]><p id="a"></p><![endif]--><p id="b"></p>', 'p', ['b']],
            'for all but Outlook' => ['<!--[if !mso]><!--><p id="a"></p><!--<![endif]-->', 'p', ['a']],
            'inside a style tag' => ['<style>/* <p> */</style><p id="a"></p>', 'p', ['a']],
            'inside a style tag without an end' => ['<p id="a"></p><style>/* <p> */', 'p', ['a']],
            'empty' => ['<p id="a"></p><p id="b">1</p><p id="c"><b></b></p>', 'p:empty', ['a']],
            'root' => ['<!doctype html><html xmlns="http://www.w3.org/1999/xhtml" xmlns:v="v"><body></body></html>', ':root', ['html']],
            'tag of Outlook' => ['<v:rect v:ext="edit" id="a"><p id="b"></p></v:rect>', '#a > p', ['b']],
            'attribute of Outlook' => ['<v:rect xmlns:v="v" v:ext="edit" id="a"></v:rect>', 'v\\:rect[v\\:ext=edit]', ['a']],
            'attribute with an odd name' => ['<p id="a" @click="go"></p>', 'p', ['a']],
            'invalid UTF-8' => ["<p id=\"a\" title=\"\xE9\">\xE9</p>", 'p', ['a']],
            'language in an email without one' => ['<p></p>', 'p:lang(en)', []],
            'direction that depends on the text' => ['<p id="a"></p><p id="b" dir="auto"></p>', 'p:dir(ltr), p:dir(rtl)', ['a']],
            'negation of a list' => ['<p id="a"></p><p id="b" class="one"></p><p id="c" class="two"></p>', 'p:not(.one, .two)', ['a']],
            'negation of a list in a list' => ['<p id="a"></p><p id="b" class="one"></p><b id="c" class="one"></b>', ':is(p:not(.one, .two), b)', ['a', 'c']],
            'negation of a list with a mistake' => ['<p></p>', 'p:not(.one, !!)', []],
            'pseudo-element' => ['<p></p>', 'p::before', []],
            'not a selector' => ['<p></p>', 'p!!', []],
            'nothing in it' => ['', 'p', []],
        ];
    }

    /**
     * Markup, a selector with an attribute for it and the result.
     *
     * @return array<string, array{string, string, string, string, string}>
     */
    public static function attributes(): array
    {
        return [
            'only those that match' => ['<p>1</p><b>2</b>', 'p', 'id', 'a', '<p id="a">1</p><b>2</b>'],
            'none that match' => ['<P Class=a >1', 'b', 'id', 'a', '<P Class=a >1'],
            'not a selector' => ['<p></p>', 'p!!', 'id', 'a', '<p></p>'],
            'one the tag already has' => ['<p title="a" lang="en"></p>', 'p', 'title', 'b', '<p title="b" lang="en"></p>'],
            'one the tag has in another case' => ['<p TITLE=a></p>', 'p', 'title', 'b', '<p title="b"></p>'],
            'upper case' => ['<p></p>', 'p', 'data-testId', 'a', '<p data-testId="a"></p>'],
            'colon' => ['<p></p>', 'p', 'mc:edit', 'a', '<p mc:edit="a"></p>'],
            'number' => ['<p></p>', 'p', '1', 'a', '<p 1="a"></p>'],
            'empty' => ['<p></p>', 'p', 'hidden', '', '<p hidden=""></p>'],
            'quotes and entities' => ['<p></p>', 'p', 'title', '"a" & \'b\' <c>', '<p title="&quot;a&quot; &amp; \'b\' &lt;c&gt;"></p>'],
            'tag that closes itself' => ['<br/>', 'br', 'id', 'a', '<br id="a" />'],
        ];
    }

    /**
     * Markup that is easily changed by accident.
     *
     * @return array<string, array{string}>
     */
    public static function markup(): array
    {
        return [
            'nothing' => [''],
            'text' => ['1 < 2 & 3 > 2 &nbsp; é'],
            'attributes' => ["<P Class='a'  title=\"a > b\" hidden\n>1</P >"],
            'comments' => ['<!--[if mso | IE]><table><tr><td><![endif]--><br /><!--[if mso | IE]></td></tr></table><![endif]-->'],
            'styles and scripts' => ['<style>a > b {}</style><script>if (a < b) { "</p>"; }</script>'],
            'tags without an end' => ['<ul><li>1<li>2</ul><p>1<b>'],
            'invalid UTF-8' => ["<p title=\"\xE9\">\xE9</p>"],
        ];
    }
}
