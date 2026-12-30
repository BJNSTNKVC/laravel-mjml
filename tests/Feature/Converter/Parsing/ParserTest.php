<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\Converter\Parsing;

use Bjnstnkvc\Mjml\Converter\Contracts\Node;
use Bjnstnkvc\Mjml\Converter\Nodes\Comment;
use Bjnstnkvc\Mjml\Converter\Nodes\Element;
use Bjnstnkvc\Mjml\Converter\Nodes\Text;
use Bjnstnkvc\Mjml\Converter\Parsing\Parser;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ParserTest extends TestCase
{
    /**
     * Folder with the files to read.
     */
    private const string FIXTURES = __DIR__.'/../../../Fixtures/Converter';

    #[Test]
    public function it_reads_a_file_as_mjml_does(): void
    {
        $mjml = (string) file_get_contents(self::FIXTURES.'/email.parsed.mjml');
        $official = (string) file_get_contents(self::FIXTURES.'/email.parsed.json');

        $this->assertSame(json_decode($official, associative: true), $this->describe(Parser::parse($mjml)->email()));
    }

    /**
     * Describe a node the way MJML does.
     *
     * @return array<string, mixed>
     */
    private function describe(Node $node): array
    {
        if ($node instanceof Comment) {
            return ['tag' => 'mj-raw', 'line' => $node->line, 'attributes' => [], 'content' => "<!--{$node->text}-->", 'children' => []];
        }

        $this->assertInstanceOf(Element::class, $node);

        [$texts, $children] = Collection::make($node->children)->partition(fn (Node $child): bool => $child instanceof Text);

        return [
            'tag' => $node->tag,
            'line' => $node->line,
            'attributes' => $node->attributes,
            'content' => $node->html ?? $texts->map(fn (Node $text): string => $text instanceof Text ? $text->text : '')->implode(''),
            'children' => $children->map(fn (Node $child): array => $this->describe($child))->values()->all(),
        ];
    }
}
