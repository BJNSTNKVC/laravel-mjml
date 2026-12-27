<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Helpers;

use Bjnstnkvc\Mjml\Helpers\Html;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class HtmlTest extends TestCase
{
    #[Test]
    public function it_knows_which_tags_never_have_contents(): void
    {
        $this->assertTrue(Html::isVoid('br'));
        $this->assertTrue(Html::isVoid('img'));
        $this->assertFalse(Html::isVoid('p'));
        $this->assertFalse(Html::isVoid('mj-image'));
    }

    #[Test]
    #[DataProvider('text')]
    #[DataProvider('tags')]
    #[DataProvider('inlineStyles')]
    #[DataProvider('stylesheets')]
    public function it_removes_spaces_readers_never_see(string $html, string $expected): void
    {
        $this->assertSame($expected, Html::minify($html));
    }

    #[Test]
    #[DataProvider('kept')]
    public function it_keeps_spaces_that_matter(string $html): void
    {
        $this->assertSame($html, Html::minify($html));
    }

    /**
     * Text and how it is minified.
     *
     * @return array<string, array{string, string}>
     */
    public static function text(): array
    {
        return [
            'spaces' => ['<p>Hello   John Doe</p>', '<p>Hello John Doe</p>'],
            'line breaks' => ["<p>Hello\n\n    John Doe</p>", "<p>Hello\nJohn Doe</p>"],
            'spaces before a line break' => ["<p>Hello \t\r\nJohn Doe</p>", "<p>Hello\nJohn Doe</p>"],
            'spaces between tags' => ["<div>\n    <b>John</b>  <b>Doe</b>\n</div>", "<div>\n<b>John</b> <b>Doe</b>\n</div>"],
            'less-than signs' => ['<p>1 < 2  < 3</p>', '<p>1 < 2 < 3</p>'],
            'conditional comments' => ["<!--[if !mso]><!-->\n\n<p>Hello  John</p>\n\n<!--<![endif]-->", "<!--[if !mso]><!-->\n<p>Hello John</p>\n<!--<![endif]-->"],
            'text that does not wrap' => ['<p style="white-space:nowrap">Hello  John</p>', '<p style="white-space:nowrap">Hello John</p>'],
            'after text that shows its spaces' => ['<p style="white-space:pre">Hello  John</p>  <p>Jane  Doe</p>', '<p style="white-space:pre">Hello  John</p> <p>Jane Doe</p>'],
            'invalid characters' => ["<p>\xff   John</p>", "<p>\xff John</p>"],
        ];
    }

    /**
     * Tags and how they are minified.
     *
     * @return array<string, array{string, string}>
     */
    public static function tags(): array
    {
        return [
            'an attribute per line' => ["<td\n    align=\"left\"\n    width=\"300\"\n>", '<td align="left" width="300">'],
            'empty classes and styles' => ['<td class="" align="left" style="">', '<td align="left">'],
            'other empty attributes' => ['<img alt="" src="logo.png">', '<img alt="" src="logo.png">'],
            'spaces in attributes' => ['<img  alt="John  Doe"  title=\'Jane  Doe\'>', '<img alt="John  Doe" title=\'Jane  Doe\'>'],
            'tags of Outlook' => ["<!--[if mso]><v:fill\n    type=\"tile\"\n/><![endif]-->", '<!--[if mso]><v:fill type="tile" /><![endif]-->'],
        ];
    }

    /**
     * Inline styles and how they are minified.
     *
     * @return array<string, array{string, string}>
     */
    public static function inlineStyles(): array
    {
        return [
            'declarations' => ['<p style="color: red; margin: 0 auto;">', '<p style="color:red;margin:0 auto;">'],
            'a declaration per line' => ["<p style=\"\n    color : red;\n    margin: 0  auto;\n\">", '<p style="color:red;margin:0 auto;">'],
            'addresses' => ["<p style=\"background: url('a; b.png')  top;\">", "<p style=\"background:url('a; b.png') top;\">"],
            'quotes' => ["<p style=\"font-family: 'Open  Sans',  Arial;\">", "<p style=\"font-family:'Open  Sans', Arial;\">"],
            'escaped quotes' => ['<p style="font-family: &quot;Open Sans&quot; , &#039;Lato&#039; , Arial;">', '<p style="font-family:&quot;Open Sans&quot; , &#039;Lato&#039; , Arial;">'],
        ];
    }

    /**
     * Stylesheets and how they are minified.
     *
     * @return array<string, array{string, string}>
     */
    public static function stylesheets(): array
    {
        return [
            'rules' => ["<style type=\"text/css\">\n    p { margin: 0; }\n    a :hover { color: red; }\n</style>", '<style type="text/css"> p { margin: 0; } a :hover { color: red; } </style>'],
            'quotes in a rule' => ['<style>p::after  { content: "John  Doe"; }</style>', '<style>p::after { content: "John  Doe"; }</style>'],
            'comments in a stylesheet' => ["<style>/* Don't  wrap */  p  { content: 'a  b'; }</style>", "<style>/* Don't  wrap */ p { content: 'a  b'; }</style>"],
        ];
    }

    /**
     * Markup with spaces that have to stay.
     *
     * @return array<string, array{string}>
     */
    public static function kept(): array
    {
        return [
            'preformatted text' => ["<pre>Hello\n\n    <b>John  Doe</b></pre>"],
            'text fields' => ["<textarea>Hello\n\nJohn</textarea>"],
            'scripts' => ["<script type=\"application/ld+json\">{\n    \"name\": \"<b>  John\"\n}</script>"],
            'comments' => ["<!--\n    Hello   John\n-->"],
            'non-breaking spaces' => ["<p>Hello\u{a0}\u{a0}John</p>"],
            'pre' => ["<p style=\"color: red; white-space: pre\">Hello\n\nJohn  Doe</p>"],
            'pre-line' => ["<p style='white-space:pre-line'>Hello\n\nJohn  Doe</p>"],
            'pre-wrap' => ["<p style=\"white-space:pre-wrap\">Hello\n\nJohn  Doe</p>"],
            'break-spaces' => ["<p style=\"white-space:break-spaces\">Hello\n\nJohn  Doe</p>"],
            'tags of the same name inside' => ["<div style=\"white-space: pre\">Hello  <div>John  <div>Doe</div>  </div>\n\nLorem  ipsum</div>"],
        ];
    }
}
