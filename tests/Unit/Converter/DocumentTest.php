<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Converter;

use Bjnstnkvc\Mjml\Converter\Nodes\Comment;
use Bjnstnkvc\Mjml\Converter\Nodes\Element;
use Bjnstnkvc\Mjml\Converter\Nodes\Text;
use Bjnstnkvc\Mjml\Converter\Parsing\Parser;
use Bjnstnkvc\Mjml\Exceptions\InvalidMjml;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class DocumentTest extends TestCase
{
    #[Test]
    public function it_keeps_everything_a_file_holds(): void
    {
        $document = Parser::parse("<!-- Footer -->\n<mj-section></mj-section>\n<mj-section></mj-section>");

        $this->assertEquals(
            [
                new Comment(' Footer ', 1),
                new Element('mj-section', [], [], null, 2),
                new Element('mj-section', [], [], null, 3),
            ],
            $document->nodes,
        );
    }

    #[Test]
    public function it_finds_the_email(): void
    {
        $email = Parser::parse("<?xml version=\"1.0\"?>\n<!-- Welcome -->\n<mjml lang=\"en\"></mjml>\n<!-- End -->")->email();

        $this->assertEquals(new Element('mjml', ['lang' => 'en'], [], null, 3), $email);
    }

    #[Test]
    public function it_knows_a_partial(): void
    {
        $this->assertTrue(Parser::parse('<mj-section></mj-section>')->isPartial());
        $this->assertTrue(Parser::parse('')->isPartial());
        $this->assertFalse(Parser::parse('<mjml></mjml>')->isPartial());
    }

    #[Test]
    public function it_leaves_out_the_tags_of_blade_components(): void
    {
        $document = Parser::parse('<x-box><x:slot><mj-section>John<X-Alert /></mj-section></x:slot><!-- Doe --></x-box><xmp></xmp>');
        $email = $document->withoutBlade();

        $this->assertEquals(
            [
                new Element('mj-section', [], [new Text('John', 1)], null, 1),
                new Comment(' Doe ', 1),
                new Element('xmp', [], [], null, 1),
            ],
            $email->nodes,
        );
    }

    #[Test]
    #[DataProvider('withoutEmail')]
    public function it_reports_a_file_that_is_not_one_email(string $mjml): void
    {
        $this->expectException(InvalidMjml::class);
        $this->expectExceptionMessage('The email is not in a single <mjml> tag.');

        Parser::parse($mjml)->email();
    }

    /**
     * Files that hold no email, or more than one.
     *
     * @return array<string, array{string}>
     */
    public static function withoutEmail(): array
    {
        return [
            'empty' => [''],
            'only text' => ['Lorem ipsum'],
            'only a comment' => ['<!-- <mjml></mjml> -->'],
            'several emails' => ['<mjml></mjml><mjml></mjml>'],
            'closed too early' => ['<mjml /><mj-body></mj-body></mjml>'],
            'component outside of the email' => ['<mjml></mjml><mj-section></mj-section>'],
            'a partial' => ['<mj-section></mj-section>'],
        ];
    }
}
