<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Converter\Translation\Expressions;

use Bjnstnkvc\Mjml\Converter\Translation\Expressions\Tokens;
use Bjnstnkvc\Mjml\Exceptions\UnsupportedExpression;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class TokensTest extends TestCase
{
    /**
     * @param  list<string>  $expected
     */
    #[Test]
    #[DataProvider('expressions')]
    public function it_reads_the_tokens_of_an_expression(string $expression, array $expected): void
    {
        $tokens = Tokens::read($expression);
        $taken = [];

        while ($tokens->next() !== null) {
            $taken[] = $tokens->take();
        }

        $this->assertSame($expected, $taken);
    }

    #[Test]
    #[DataProvider('unreadable')]
    public function it_rejects_what_it_cannot_read(string $expression): void
    {
        $this->expectException(UnsupportedExpression::class);

        Tokens::read($expression);
    }

    #[Test]
    public function it_takes_tokens_in_order(): void
    {
        $tokens = Tokens::read('a is not b|safe');

        $this->assertTrue($tokens->drop('|', 'safe'));
        $this->assertFalse($tokens->drop('|', 'safe'));
        $this->assertSame('a', $tokens->takeName());
        $this->assertFalse($tokens->skip('not'));
        $this->assertTrue($tokens->follow('is', 'not'));
        $this->assertSame('is', $tokens->next());
        $this->assertSame('not', $tokens->next(1));
        $this->assertNull($tokens->next(3));
        $this->assertSame('is', $tokens->takeOneOf('in', 'is'));
        $this->assertNull($tokens->takeOneOf('in', 'is'));
        $this->assertTrue($tokens->skip('not', 'b'));

        $tokens->finish();
    }

    #[Test]
    public function it_drops_nothing_when_there_are_too_few_tokens(): void
    {
        $this->assertFalse(Tokens::read('safe')->drop('|', 'safe'));
    }

    #[Test]
    public function it_requires_tokens_that_have_to_be_there(): void
    {
        $attempts = [
            fn (): string => Tokens::read('')->take(),
            fn (): string => Tokens::read('1')->takeName(),
            fn (): null => Tokens::read('a')->expect('b'),
            fn (): null => Tokens::read('a')->finish(),
        ];

        foreach ($attempts as $attempt) {
            try {
                $attempt();

                $this->fail('The tokens were accepted.');
            } catch (UnsupportedExpression $exception) {
                $this->assertSame('The expression has no counterpart in Blade.', $exception->getMessage());
            }
        }
    }

    #[Test]
    public function it_tells_what_a_token_is(): void
    {
        $this->assertTrue(Tokens::isName('prénom'));
        $this->assertFalse(Tokens::isName("'a'"));
        $this->assertTrue(Tokens::isNumber('1.5'));
        $this->assertFalse(Tokens::isNumber('a1'));
        $this->assertTrue(Tokens::isQuoted("'a'"));
        $this->assertFalse(Tokens::isQuoted('a'));
    }

    /**
     * Expressions, with their tokens.
     *
     * @return array<string, array{string, list<string>}>
     */
    public static function expressions(): array
    {
        return [
            'nothing' => ['  ', []],
            'names and signs' => [' a.b|c(d=1) ', ['a', '.', 'b', '|', 'c', '(', 'd', '=', '1', ')']],
            'operators' => ['a>=b//c**d!=e', ['a', '>=', 'b', '//', 'c', '**', 'd', '!=', 'e']],
            'operators of twig' => ['a<=>b===c!==d??e?:f?.g..h=>i?j', ['a', '<=>', 'b', '===', 'c', '!==', 'd', '??', 'e', '?:', 'f', '?.', 'g', '..', 'h', '=>', 'i', '?', 'j']],
            'numbers' => ['1.5+0.25-10', ['1.5', '+', '0.25', '-', '10']],
            'numbers in a path' => ['a.0.1', ['a', '.', '0', '.', '1']],
            'texts' => ["'a \"b\"' ~ \"c\\\"d\"", ["'a \"b\"'", '~', '"c\\"d"']],
            'spaces that never break' => ["a\u{A0}b", ['a', 'b']],
        ];
    }

    /**
     * Expressions with something that is no token.
     *
     * @return array<string, array{string}>
     */
    public static function unreadable(): array
    {
        return [
            'quote without an end' => ["a 'b"],
            'unknown sign' => ['a & b'],
            'variable of php' => ['$a'],
            'number with a needless zero' => ['a + 010'],
            'number that is too long' => ['12345678901234567890'],
        ];
    }
}
