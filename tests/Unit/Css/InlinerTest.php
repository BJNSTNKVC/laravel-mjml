<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Css;

use Bjnstnkvc\Mjml\Css\Inliner;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class InlinerTest extends TestCase
{
    #[Test]
    public function it_changes_nothing_without_rules(): void
    {
        $this->assertSame('<p Class=a >1', Inliner::inline('<p Class=a >1', '/* p { color: red; } */'));
    }

    #[Test]
    #[DataProvider('styles')]
    public function it_puts_css_on_elements(string $html, string $css, string $expected): void
    {
        $this->assertSame($expected, Inliner::inline($html, $css));
    }

    /**
     * Markup, the CSS for it and the result.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function styles(): array
    {
        return [
            'only those that match' => ['<p>1</p><b>2</b>', 'p { color: red; }', '<p style="color: red;">1</p><b>2</b>'],
            'later rule' => ['<p></p>', 'p { color: red; } p { color: blue; }', '<p style="color: blue;"></p>'],
            'more specific rule' => ['<p class="a"></p>', '.a { color: red; } p { color: blue; }', '<p class="a" style="color: red;"></p>'],
            'negation of a list' => ['<p class="x">1</p><p>2</p>', 'p:not(.x, .y) { color: red; }', '<p class="x">1</p><p style="color: red;">2</p>'],
            'negation of a list among other rules' => ['<p class="a"></p>', 'p:not(.x, .y) { color: red; } p.a { color: blue; }', '<p class="a" style="color: red;"></p>'],
            'inline style' => ['<p style="color: red"></p>', 'p { color: blue; margin: 0; }', '<p style="margin: 0; color: red;"></p>'],
            'important rule' => ['<p style="color: red"></p>', 'p { color: blue !important; }', '<p style="color: blue;"></p>'],
            'important inline style' => ['<p style="color: red !important"></p>', 'p { color: blue !important; }', '<p style="color: red;"></p>'],
            'less important in the same rule' => ['<p></p>', 'p { color: red !important; color: blue; }', '<p style="color: red;"></p>'],
            'fallback in the same rule' => ['<p></p>', 'p { color: red; color: rgb(0 0 0 / 50%); }', '<p style="color: red; color: rgb(0 0 0 / 50%);"></p>'],
            'fallback replaced by another rule' => ['<p></p>', 'p { color: red; color: blue; } p { color: green; }', '<p style="color: green;"></p>'],
            'fallback in the inline style' => ['<p style="width: 1px; width: 2px"></p>', 'p { margin: 0; }', '<p style="margin: 0; width: 1px; width: 2px;"></p>'],
            'one side after all of them' => ['<p class="a"></p>', '.a { padding-left: 1px; } p { padding: 0; }', '<p class="a" style="padding: 0; padding-left: 1px;"></p>'],
            'quotes' => ['<p style="font-family: &quot;Open Sans&quot;, &#039;Arial&#039;"></p>', 'p { quotes: "<" ">"; }', "<p style=\"quotes: '&lt;' '&gt;'; font-family: 'Open Sans', 'Arial';\"></p>"],
            'contents of a pseudo-element' => ['<p></p>', 'p { content: "a"; }', '<p></p>'],
            'tag that closes itself' => ['<br class="a"/>', 'br { color: red; }', '<br class="a" style="color: red;" />'],
            'tag without attributes that closes itself' => ['<br/>', 'br { color: red; }', '<br style="color: red;" />'],
            'address without quotes' => ['<a href=https://example.com/>1</a><a href=https://example.com/ >2</a>', 'a { color: red; }', '<a href=https://example.com/ style="color: red;">1</a><a href=https://example.com/ style="color: red;">2</a>'],
            'attribute that looks like a style' => ['<p title=" style=a" STYLE=color:red></p>', 'p { margin: 0; }', '<p title=" style=a" style="margin: 0; color: red;"></p>'],
            'invalid UTF-8' => ["<p title=\"\xE9\">\xE9</p>", 'p { margin: 0; }', "<p title=\"\xE9\" style=\"margin: 0;\">\xE9</p>"],
            'tags without a look' => ['<head><title>1</title></head>', '* { color: red; }', '<head><title>1</title></head>'],

            'variable' => ['<p></p>', 'p { --a: red; color: var(--a); }', '<p style="color: red;"></p>'],
            'variable set further outwards' => ['<div><b><p></p></b></div>', 'div { --a: red; } p { color: var( --a ); }', '<div><b><p style="color: red;"></p></b></div>'],
            'variable from an inline style' => ['<p style="--a: red"></p>', 'p { color: var(--a); }', '<p style="color: red;"></p>'],
            'variable in a variable' => ['<p></p>', 'p { --a: var(--b); --b: 1px; margin: var(--a) var(--b); }', '<p style="margin: 1px 1px;"></p>'],
            'variable in itself' => ['<p></p>', 'p { --a: var(--a); color: var(--a); }', '<p style="color: var(--a);"></p>'],
            'fallback of a variable' => ['<p></p>', 'p { color: var(--a, rgb(1, 2, 3)); margin: var(--a, var(--b, 1px)); }', '<p style="color: rgb(1, 2, 3); margin: 1px;"></p>'],
            'unknown variable' => ['<p></p>', 'p { color: var(--a); }', '<p style="color: var(--a);"></p>'],

            'size in pixels' => ['<td width="5"></td>', 'td { width: 10px; height: 20px; }', '<td width="10" style="width: 10px; height: 20px;" height="20"></td>'],
            'size in percent' => ['<table></table><img>', '* { width: 50%; }', '<table style="width: 50%;" width="50%"></table><img style="width: 50%;">'],
            'automatic size' => ['<img>', 'img { height: auto; }', '<img style="height: auto;" height="auto">'],
            'size in another unit' => ['<td></td>', 'td { width: 5em; }', '<td style="width: 5em;"></td>'],
            'size of another tag' => ['<div></div>', 'div { width: 10px; }', '<div style="width: 10px;"></div>'],
            'attributes of a table' => ['<td></td>', 'td { background-color: red; text-align: right; vertical-align: top; }', '<td style="background-color: red; text-align: right; vertical-align: top;" bgcolor="red" align="right" valign="top"></td>'],
            'background image of a table' => ['<td></td>', 'td { background-image: url("a.png"); }', '<td style="background-image: url(\'a.png\');" background="a.png"></td>'],
            'gradient of a table' => ['<td></td>', 'td { background-image: linear-gradient(red, blue); }', '<td style="background-image: linear-gradient(red, blue);"></td>'],
            'alignment of another tag' => ['<div></div>', 'div { text-align: right; }', '<div style="text-align: right;"></div>'],
        ];
    }
}
