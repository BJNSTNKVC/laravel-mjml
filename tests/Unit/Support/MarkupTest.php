<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Support;

use Bjnstnkvc\Mjml\Tests\Support\Markup;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class MarkupTest extends TestCase
{
    #[Test]
    public function it_puts_each_part_on_a_line(): void
    {
        $this->assertSame(
            <<<'HTML'
                <style type="text/css">
                .a,.b{
                color:red;margin:0
                }
                </style>
                <!--[if mso | IE]>
                <td align="left" width="600">
                <![endif]-->
                <p>
                Hello 
                <b>
                John
                </b>
                </p>
                HTML,
            Markup::normalize(<<<'HTML'
                <style type="text/css">
                    .a, .b { color: red; margin: 0; }
                </style>
                <!--[if mso | IE]><td width="600" align="left" ><![endif]-->
                <p>
                    Hello <b>John</b>
                </p>
                HTML),
        );
    }

    #[Test]
    #[DataProvider('formatting')]
    public function it_ignores_formatting(string $one, string $other): void
    {
        $this->assertSame(Markup::normalize($one), Markup::normalize($other));
    }

    #[Test]
    #[DataProvider('differences')]
    public function it_keeps_differences(string $one, string $other): void
    {
        $this->assertNotSame(Markup::normalize($one), Markup::normalize($other));
    }

    /**
     * Markup that mail clients show the same way.
     *
     * @return array<string, array{string, string}>
     */
    public static function formatting(): array
    {
        return [
            'indentation' => ['<table><tr><td>Hello</td></tr></table>', "<table>\n  <tr>\n    <td>\n      Hello\n    </td>\n  </tr>\n</table>"],
            'line breaks in text' => ['<p>Hello John</p>', "<p>Hello\n    John</p>"],
            'spaces around a line break tag' => ['<p>Hello<br>John</p>', "<p>Hello\n<br />\nJohn</p>"],
            'spaces around comments' => ['<p>One</p><!-- Two --><!-- Three --><p>Four</p>', "<p>One</p>\n<!-- Two -->\n<!-- Three -->\n<p>Four</p>"],
            'attribute order' => ['<td align="left" width="300">', '<td width="300" align="left">'],
            'attribute quotes' => ['<td align="left">', "<td align='left'>"],
            'attribute line breaks' => ['<td align="left" width="300">', "<td\n    align=\"left\"\n    width=\"300\"\n>"],
            'closing slashes' => ['<img src="a.png">', '<img src="a.png" />'],
            'closing slashes of cells' => ['<td width="1"></td><td>John</td>', '<td width="1" /><td>John</td>'],
            'empty classes' => ['<td>', '<td class="">'],
            'spaces between classes' => ['<td class="one two">', '<td class=" one  two ">'],
            'spaces in inline styles' => ['<td style="color:red;margin:0 auto;">', '<td style="color: red; margin: 0 auto">'],
            'entities in attributes' => ['<a href="/?a=1&b=2">', '<a href="/?a=1&amp;b=2">'],
            'entities in text' => ["<p>John's</p>", '<p>John&#039;s</p>'],
            'spaces in stylesheets' => ['<style>.a{color:red}</style>', "<style>\n  .a {\n    color: red;\n  }\n</style>"],
            'spaces between selectors' => ['<style>.a > .b ~ .c + .d{}</style>', '<style>.a>.b~.c+.d{}</style>'],
            'spaces before important' => ['<td style="color:red !important"><style>.a{color:red !important}</style>', '<td style="color:red!important"><style>.a{color:red!important}</style>'],
            'random IDs' => ['<input id="0123456789abcdef"><label for="0123456789abcdef">', '<input id="fedcba9876543210"><label for="fedcba9876543210">'],
        ];
    }

    /**
     * Markup that mail clients may show differently.
     *
     * @return array<string, array{string, string}>
     */
    public static function differences(): array
    {
        return [
            'text' => ['<p>John</p>', '<p>Jane</p>'],
            'spaces next to inline tags' => ['<p>Hello <b>John</b></p>', '<p>Hello<b>John</b></p>'],
            'spaces between links' => ['<a>One</a> <a>Two</a>', '<a>One</a><a>Two</a>'],
            'spaces between links and Outlook cells' => ['<a>One</a> <!--[if mso]></td><td><![endif]--><a>Two</a>', '<a>One</a><!--[if mso]></td><td><![endif]--><a>Two</a>'],
            'spaces between links and comments' => ['<a>One</a> <!-- Two --> <a>Three</a>', '<a>One</a><!-- Two --><a>Three</a>'],
            'non-breaking spaces' => ['<p>&nbsp;</p>', '<p> </p>'],
            'escaped tags' => ['<p>&lt;b&gt;</p>', '<p><b></p>'],
            'attribute values' => ['<td width="300">', '<td width="200">'],
            'missing attributes' => ['<td align="left" width="300">', '<td width="300">'],
            'empty alternative texts' => ['<img alt="">', '<img>'],
            'repeated attributes' => ['<td width="300">', '<td width="300" width="300">'],
            'inline style order' => ['<td style="padding:0;padding-top:10px">', '<td style="padding-top:10px;padding:0">'],
            'descendant selectors' => ['<style>.a :hover{color:red}</style>', '<style>.a:hover{color:red}</style>'],
            'Outlook conditions' => ['<!--[if mso]><td><![endif]-->', '<!--[if !mso]><!--><td><!--<![endif]-->'],
            'neighbouring Outlook conditions' => ['<!--[if mso | IE]></td><td><![endif]-->', "<!--[if mso | IE]></td><![endif]-->\n<!--[if mso | IE]><td><![endif]-->"],
            'closing slashes of Outlook tags' => ['<v:fill />', '<v:fill>'],
            'IDs that belong together' => ['<input id="0123456789abcdef"><label for="0123456789abcdef">', '<input id="0123456789abcdef"><label for="fedcba9876543210">'],
        ];
    }
}
