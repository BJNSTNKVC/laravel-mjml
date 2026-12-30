<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Converter\Parsing;

use Bjnstnkvc\Mjml\Converter\Contracts\Node;
use Bjnstnkvc\Mjml\Converter\Nodes\Comment;
use Bjnstnkvc\Mjml\Converter\Nodes\Element;
use Bjnstnkvc\Mjml\Converter\Nodes\Text;
use Bjnstnkvc\Mjml\Converter\Parsing\Parser;
use Bjnstnkvc\Mjml\Exceptions\InvalidMjml;
use Bjnstnkvc\Mjml\Validation\Problem;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ParserTest extends TestCase
{
    /**
     * @param  list<Node>  $expected
     */
    #[Test]
    #[DataProvider('markup')]
    public function it_reads_markup(string $mjml, array $expected): void
    {
        $this->assertEquals($expected, Parser::parse($mjml)->nodes);
    }

    /**
     * @param  array<string, string>  $expected
     */
    #[Test]
    #[DataProvider('attributes')]
    public function it_reads_attributes_as_written(string $written, array $expected): void
    {
        $this->assertEquals([new Element('mj-image', $expected, [], null, 1)], Parser::parse("<mj-image{$written}>")->nodes);
    }

    #[Test]
    #[DataProvider('html')]
    public function it_keeps_html_as_written(string $html): void
    {
        $this->assertEquals(
            [new Element('mj-text', [], [], $html, 1), new Element('mj-spacer', [], [], null, 2)],
            Parser::parse("<mj-text> {$html} </mj-text>\n<mj-spacer />")->nodes,
        );
    }

    /**
     * @param  list<string>  $expected
     */
    #[Test]
    #[DataProvider('mistakes')]
    public function it_reports_mistakes_it_can_read_a_file_with(string $mjml, array $expected): void
    {
        $problems = Collection::make(Parser::parse($mjml)->problems)
            ->map(fn (Problem $problem): string => $problem->toString())
            ->all();

        $this->assertSame($expected, $problems);
    }

    #[Test]
    #[DataProvider('unfinished')]
    public function it_reports_a_tag_that_never_ends(string $mjml, int $line): void
    {
        $this->expectException(InvalidMjml::class);
        $this->expectExceptionMessage("The tag on line {$line} never ends.");

        Parser::parse($mjml);
    }

    #[Test]
    public function it_reports_a_file_that_is_too_complex(): void
    {
        $this->expectException(InvalidMjml::class);
        $this->expectExceptionMessage('The file is too large or too complex to read.');

        Parser::parse('<!--'.Str::repeat('- ', 3_000_000).'-->');
    }

    #[Test]
    public function it_reports_a_file_in_another_encoding(): void
    {
        $this->expectException(InvalidMjml::class);
        $this->expectExceptionMessage('The file is not saved as UTF-8.');

        Parser::parse("<mj-text>Caf\xE9</mj-text>");
    }

    #[Test]
    public function it_reads_large_files(): void
    {
        $text = Str::repeat("Lorem <b>ipsum</b> &amp; dolor - sit < amet\n", 10_000).'.';
        $image = 'data:image/png;base64,'.Str::repeat('A', 1_000_000);
        $unclosed = Str::repeat('<p>Lorem', 10_000);

        $this->assertEquals(
            [
                new Comment($text, 1),
                new Element('mj-text', [], [], $text, 10_001),
                new Element('mj-image', ['src' => $image], [], null, 20_001),
                new Element('mj-text', [], [], $unclosed, 20_001),
            ],
            Parser::parse("<!--{$text}--><mj-text>{$text}</mj-text><mj-image src=\"{$image}\" /><mj-text>{$unclosed}</mj-text>")->nodes,
        );
    }

    /**
     * Markup and the nodes it consists of.
     *
     * @return array<string, array{string, list<Node>}>
     */
    public static function markup(): array
    {
        $image = new Element('mj-image', [], [], null, 1);
        $text = new Element('mj-text', [], [], 'Hi', 1);

        return [
            'nothing' => ['', []],
            'only spaces' => [" \n ", []],
            'nested tags' => ['<mj-column><mj-text>Hi</mj-text></mj-column>', [new Element('mj-column', [], [$text], null, 1)]],
            'tag in upper case' => ['<MJ-Text>Hi</mj-TEXT>', [$text]],
            'space in a closing tag' => ["<mj-text>Hi</ mj-text\n>", [$text]],
            'self-closing tag' => ['<mj-column/><mj-text />', [new Element('mj-column', [], [], null, 1), new Element('mj-text', [], [], '', 1)]],
            'lines of tags' => ["\n<mj-column\n>\n<mj-image>", [new Element('mj-column', [], [new Element('mj-image', [], [], null, 4)], null, 2)]],
            'lines with a carriage return' => ["\r\n\r\n<mj-image>", [new Element('mj-image', [], [], null, 3)]],
            'text between tags' => ["<mj-column>\n\n Hi & bye \n<mj-image /></mj-column>", [new Element('mj-column', [], [new Text('Hi & bye', 3), new Element('mj-image', [], [], null, 4)], null, 1)]],
            'text with a smaller than sign' => ['1 < 2 <3', [new Text('1 < 2 <3', 1)]],
            'character data' => ["<![CDATA[\n<b> & ]]><mj-image>", [new Text('<b> &', 2), new Element('mj-image', [], [], null, 2)]],
            'comment' => ['<!-- <mj-text> - -- --><mj-image>', [new Comment(' <mj-text> - -- ', 1), $image]],
            'comment without an end' => ['<!-- <mj-image>', [new Comment(' <mj-image>', 1)]],
            'empty comment' => ['<!--><!---><mj-image>', [$image]],
            'declarations' => ['<?xml version="1.0"?><!DOCTYPE mjml><mj-image>', [$image]],
            'byte order mark' => ["\u{FEFF}<mj-image>", [$image]],
            'closing tag without an opening one' => ['</mj-column></><mj-image>', [$image]],
            'tag closed by the one around it' => [
                '<mj-section><mj-column><mj-text>Hi</mj-section><mj-image>',
                [new Element('mj-section', [], [new Element('mj-column', [], [$text], null, 1)], null, 1), $image],
            ],
            'tag closed by the end of the file' => ['<mj-column><mj-text>Hi', [new Element('mj-column', [], [$text], null, 1)]],
            'include without a closing tag' => ['<mj-include path="a.mjml"><mj-image>', [new Element('mj-include', ['path' => 'a.mjml'], [], null, 1), $image]],
            'include with a closing tag' => ['<mj-include path="a.mjml"></mj-include><mj-image>', [new Element('mj-include', ['path' => 'a.mjml'], [], null, 1), $image]],
            'line break between tags' => ['<br><mj-image>', [new Element('br', [], [], null, 1), $image]],
            'stylesheet between tags' => ['<style>a > b { c: "<i>" }</style><mj-image>', [new Element('style', [], [], 'a > b { c: "<i>" }', 1), $image]],
            'unknown tag' => ['<x-chart><x-bar></x-bar></x-chart>', [new Element('x-chart', [], [new Element('x-bar', [], [], null, 1)], null, 1)]],
        ];
    }

    /**
     * Attributes as written, with their values by name.
     *
     * @return array<string, array{string, array<string, string>}>
     */
    public static function attributes(): array
    {
        return [
            'double quotes' => [' alt="John\'s"', ['alt' => "John's"]],
            'single quotes' => [" alt='\"John\"'", ['alt' => '"John"']],
            'no quotes' => [' href=https://example.com/ alt=John', ['href' => 'https://example.com/', 'alt' => 'John']],
            'no value' => [' inline alt=""', ['inline' => '', 'alt' => '']],
            'spaces around the equals sign' => [" alt\n = \"John\"", ['alt' => 'John']],
            'no spaces between' => [' alt="John"title="Jane"', ['alt' => 'John', 'title' => 'Jane']],
            'several lines' => ["\n  alt=\"John\n  Doe\"\n", ['alt' => "John\n  Doe"]],
            'upper case' => [' cssClass="Wide"', ['cssClass' => 'Wide']],
            'written twice' => [' alt="John" alt="Jane"', ['alt' => 'John']],
            'entities' => [' href="?a=1&amp;b=2&c=3" alt="&nbsp;"', ['href' => '?a=1&amp;b=2&c=3', 'alt' => '&nbsp;']],
            'tags' => [' alt="<b>1 > 0</b>"', ['alt' => '<b>1 > 0</b>']],
            'placeholders' => [' alt="{{ user.name }}" title="{% if a > b %}"', ['alt' => '{{ user.name }}', 'title' => '{% if a > b %}']],
            'slashes' => [' / alt="John" / title="Jane" /', ['alt' => 'John', 'title' => 'Jane']],
        ];
    }

    /**
     * HTML that is not read any further.
     *
     * @return array<string, array{string}>
     */
    public static function html(): array
    {
        return [
            'nothing' => [''],
            'unclosed tags' => ['<p>Hello<p>John<br><b>Doe'],
            'crossed tags' => ['<b>John <i>Doe</b></i>'],
            'closing tags without an opening one' => ['John</div></mj-column>'],
            'entities' => ['John &amp; Jane &copy; &unknown; &'],
            'smaller than sign' => ['1 < 2 <3 << 4'],
            'attribute with a closing tag' => ['<a title="</mj-text>">John</a>'],
            'comment with a closing tag' => ['<!-- </mj-text> --> John'],
            'conditional comments' => ['<!--[if mso]><table><tr><td><![endif]--> John <!--[if !mso]><!-->Doe<!--<![endif]-->'],
            'character data with a closing tag' => ['<![CDATA[ </mj-text> ]]> John'],
            'stylesheet with a closing tag' => ['<style>a::after { content: "</mj-text>" }</style>'],
            'script with a smaller than sign' => ['<script>if (a<b) { c("</mj-text>") }</script>'],
            'tag of the same name' => ['John <mj-text>Doe</mj-text>'],
            'other components' => ['<mj-image src="a.png"> <mj-raw>John</mj-raw>'],
            'other template languages' => ['{{#if a < b}} <?php echo 1 ?> {% if a > b %} <%= name %>'],
        ];
    }

    /**
     * Markup with mistakes, and how they are reported.
     *
     * @return array<string, array{string, list<string>}>
     */
    public static function mistakes(): array
    {
        return [
            'none' => ["<mjml>\n<mj-include path=\"a.mjml\"></mj-include><br></br><mj-text>Hi</mj-text></mjml>", []],
            'none in html' => ['<mj-text><p>Hi</b><a "b">John</mj-text>', []],
            'upper case without a loss' => ['<MJ-Column><MJ-Text></MJ-Text><MJ-Image /></MJ-Column>', []],
            'text that is never closed' => ["<mj-column>\n<mj-text>Hi</mj-column>", ['Line 2 (mj-text) — mj-text is never closed, so MJML leaves out its contents']],
            'empty text that is never closed' => ['<mj-column><mj-text></mj-column>', ['Line 1 (mj-text) — mj-text is never closed']],
            'text closed in another case' => ["\n<mj-text>Hi</MJ-Text>", ['Line 2 (mj-text) — mj-text is closed by </MJ-Text>, so MJML leaves out its contents']],
            'text closed with a space' => ["<mj-text>Hi</ mj-text\n>", ['Line 1 (mj-text) — mj-text is closed by </ mj-text >, so MJML leaves out its contents']],
            'component that is never closed' => ["<mj-section>\n<mj-column></mj-section>", ['Line 2 (mj-column) — mj-column is never closed']],
            'file that is cut off' => ["<mjml>\n<mj-body>\n", ['Line 1 (mjml) — mjml is never closed', 'Line 2 (mj-body) — mj-body is never closed']],
            'closing tag without an opening one' => ["<mj-section>\n</mj-wrapper></mj-section>", ['Line 2 (mj-wrapper) — </mj-wrapper> closes nothing']],
            'quote too many' => ['<mj-image alt="John"" />', ['Line 1 (mj-image) — Attribute " has a quote in its name, so there is one missing or too many']],
            'missing quote' => ['<mj-image src="a.png /><mj-text color="red">Hi</mj-text>', [
                'Line 1 (mj-image) — Attribute red" has a quote in its name, so there is one missing or too many',
                'Line 1 (mj-text) — </mj-text> closes nothing',
                'Line 1 (mj-image) — mj-image is never closed',
            ]],
            'attribute with another name than blade can read' => ['<mj-image :src="$image" />', ["Line 1 (mj-image) — Attribute :src has a name Blade can't read, so it is left out"]],
            'several lines' => [Str::repeat("</mj-text>\n", 2).Str::repeat("\n", 8).'<mj-column>', [
                'Line 1 (mj-text) — </mj-text> closes nothing',
                'Line 2 (mj-text) — </mj-text> closes nothing',
                'Line 11 (mj-column) — mj-column is never closed',
            ]],
        ];
    }

    /**
     * Markup with a tag that never ends, and its line.
     *
     * @return array<string, array{string, int}>
     */
    public static function unfinished(): array
    {
        return [
            'missing bracket' => ["<mjml>\n<mj-body", 2],
            'missing quote' => ["<mjml>\n\n<mj-image src=\"a.png>\n</mjml>", 3],
            'missing quote in html' => ["<mj-text>\n<a href='a>John</a></mj-text>", 2],
        ];
    }
}
