<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Converter\Translation;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Syntax;
use Bjnstnkvc\Mjml\Converter\Translation\Script;
use Bjnstnkvc\Mjml\Converter\Translation\Syntaxes\Handlebars;
use Bjnstnkvc\Mjml\Converter\Values\Expression;
use Bjnstnkvc\Mjml\Exceptions\InvalidMjml;
use Illuminate\Support\Arr;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ScriptTest extends TestCase
{
    #[Test]
    public function it_puts_marks_in_place_of_expressions(): void
    {
        $contents = "Zoë {{name}}\n{{!\n<mj-text>\n}} {{{ html }}}";
        $script = Script::read($contents, new Handlebars);

        $this->assertSame(
            'Zoë '.Script::mark(0)."\n".Script::mark(1).Script::LINE.Script::LINE.' '.Script::mark(2),
            $script->contents,
        );
        $this->assertSame([1, 2, 4], Arr::map($script->expressions, fn (Expression $expression): int => $expression->line));
        $this->assertSame([0, 1, 2], $script->marks($script->contents));
        $this->assertSame(['Zoë ', 0], $script->split('Zoë '.Script::mark(0)));
        $this->assertSame($contents, $script->restore($script->contents));
    }

    #[Test]
    public function it_takes_no_marks_from_a_file(): void
    {
        $script = Script::read('a'.Script::mark(5).'b'.Script::LINE, new Handlebars);

        $this->assertSame('a5b', $script->contents);
        $this->assertFalse(Script::isIn($script->contents));
        $this->assertTrue(Script::isIn(Script::mark(0)));
    }

    #[Test]
    public function it_fails_when_a_file_cannot_be_read(): void
    {
        $syntax = $this->createStub(Syntax::class);
        $syntax->method('pattern')->willReturn('~\{\{.*?}}~u');

        $this->expectException(InvalidMjml::class);

        Script::read("\xFF", $syntax);
    }
}
