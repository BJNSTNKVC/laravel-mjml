<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Console;

use Bjnstnkvc\Mjml\Console\SyntaxFinder;
use Bjnstnkvc\Mjml\Converter\Translation\Syntaxes\Handlebars;
use Bjnstnkvc\Mjml\Converter\Translation\Syntaxes\Jinja;
use Bjnstnkvc\Mjml\Converter\Translation\Syntaxes\Nunjucks;
use Bjnstnkvc\Mjml\Converter\Translation\Syntaxes\Twig;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class SyntaxFinderTest extends TestCase
{
    #[Test]
    public function it_finds_a_template_language_by_its_name(): void
    {
        $this->assertInstanceOf(Handlebars::class, SyntaxFinder::find('handlebars'));
        $this->assertInstanceOf(Handlebars::class, SyntaxFinder::find('Handlebars'));
        $this->assertInstanceOf(Jinja::class, SyntaxFinder::find('jinja'));
        $this->assertInstanceOf(Nunjucks::class, SyntaxFinder::find('nunjucks'));
        $this->assertInstanceOf(Twig::class, SyntaxFinder::find('twig'));
        $this->assertNull(SyntaxFinder::find('blade'));
        $this->assertNull(SyntaxFinder::find(''));
    }

    #[Test]
    public function it_names_the_template_languages(): void
    {
        $this->assertSame(['handlebars', 'jinja', 'nunjucks', 'twig'], SyntaxFinder::names());
    }
}
