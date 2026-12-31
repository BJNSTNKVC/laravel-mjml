<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Contracts;

use Bjnstnkvc\Mjml\Converter\Translation\Enums\Check;
use Bjnstnkvc\Mjml\Converter\Translation\Expressions\Tokens;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Assignment;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Condition;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Literal;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Loop;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Note;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Otherwise;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Role;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Scope;
use Bjnstnkvc\Mjml\Exceptions\UnsupportedExpression;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

abstract readonly class TagSyntax implements Syntax
{
    /**
     * Pattern of a tag of MJML, which expressions don't have.
     */
    private const string MJML = '</?mj';

    /**
     * Pattern of a text between quotes.
     */
    private const string QUOTED = '(?:"(?:(?!'.self::MJML.')[^"\\\\]|\\\\.)*+"|\'(?:(?!'.self::MJML.')[^\'\\\\]|\\\\.)*+\')';

    /**
     * Pattern of any sign that takes spaces away.
     */
    private string $sign;

    /**
     * Create a new syntax instance.
     *
     * @param  list<string>  $verbatim  Tags around contents the language leaves alone.
     * @param  list<string>  $branches  Tags of another part with a condition.
     * @param  array<string, string>  $spaces  Patterns of the spaces that signs take away, if any.
     * @param  list<string>  $blocks  Other tags that have contents and an end.
     * @param  Check  $check  Check that tells whether a value counts as true.
     */
    public function __construct(
        private array $verbatim,
        private array $branches,
        private array $spaces,
        private array $blocks,
        private Check $check = Check::Truthy,
    ) {
        $signs = Collection::make($spaces)->keys()->map(fn (string $sign): string => preg_quote($sign, '~'));

        $this->sign = "(?:{$signs->implode('|')})";
    }

    /**
     * Pattern that finds each expression, with its delimiters.
     */
    public function pattern(): string
    {
        // Quotes and braces inside an expression can hold the very signs that end one,
        // so these are read as a whole first. An expression with a mistake in it ends
        // at the first sign that could, as long as it stays between the same tags.
        $contents = '(?:'.self::QUOTED.'|(?<braces>\{(?:'.self::QUOTED.'|[^"\'{}]|(?&braces))*+})|(?!%s)(?!'.self::MJML.')[^"\'{}])*+';
        $rest = '(?:(?!\{[{%#]|'.self::MJML.').)*?';

        $variable = Str::replace(['braces', '%s'], ['variable', "{$this->sign}?}}"], $contents);
        $block = Str::replace(['braces', '%s'], ['block', "{$this->sign}?%}"], $contents);

        $start = $this->start();
        $end = $this->end();

        return "~{$this->before('\{[{%#]')}(?:"
            ."{$start}(?:(?!".self::MJML."|{$end}).)*+{$end}"
            .'|\{#.*?#}'
            ."|\{\{(?:{$variable}{$this->sign}?}}|{$rest}}})"
            ."|\{%(?:{$block}{$this->sign}?%}|{$rest}%})"
            .")(?:{$this->after('}}', '%}', '#}')})?+~s";
    }

    /**
     * Part an expression has in a block.
     */
    public function role(string $expression): Role
    {
        [$sign, $body] = $this->split($expression);

        if ($sign !== '%' || $this->isVerbatim($expression)) {
            return Role::standalone();
        }

        $tag = Str::match('~^\w+~', $body);

        return match (true) {
            in_array($tag, [...$this->branches, 'else'], true) => Role::continues(),
            $this->opens($tag, $body) => Role::opens($tag),
            $tag === 'set' => Role::assigns(),
            Str::startsWith($tag, 'end') => Role::closes(Str::after($tag, 'end')),
            default => Role::standalone(),
        };
    }

    /**
     * Translate an expression, unless it is not supported.
     */
    public function translate(string $expression, Scope $scope): ?Statement
    {
        [$sign, $body] = $this->split($expression);

        if ($sign === '#') {
            return new Note(" {$body} ");
        }

        if ($this->isVerbatim($expression)) {
            return new Literal($this->verbatim($expression));
        }

        try {
            return $sign === '%' ? $this->tag($body, $scope) : $this->output(Tokens::read($body), $scope);
        } catch (UnsupportedExpression) {
            return null;
        }
    }

    /**
     * Create the reader of an expression.
     */
    abstract protected function expression(Tokens $tokens, Scope $scope): Expression;

    /**
     * Read the names and list of a loop.
     *
     * @throws UnsupportedExpression
     */
    abstract protected function loop(Tokens $tokens, Scope $scope): Loop;

    /**
     * Read an expression that prints a value.
     *
     * @throws UnsupportedExpression
     */
    abstract protected function output(Tokens $tokens, Scope $scope): Statement;

    /**
     * Whether a tag has contents and an end.
     */
    protected function opens(string $tag, string $body): bool
    {
        $isCapture = Str::isMatch('~^set\s+\w+\s*(?:\|.*)?$~sD', $body);

        return $isCapture || in_array($tag, ['if', 'for', ...$this->verbatim, ...$this->blocks], true);
    }

    /**
     * Read the condition of a tag.
     *
     * @throws UnsupportedExpression
     */
    protected function condition(Tokens $tokens, Scope $scope): Condition
    {
        $value = $this->expression($tokens, $scope)->condition();

        $tokens->finish();

        return Condition::that($value, $scope, $this->check);
    }

    /**
     * Translate a tag.
     *
     * @throws UnsupportedExpression
     */
    private function tag(string $body, Scope $scope): ?Statement
    {
        $tokens = Tokens::read($body);
        $name = $tokens->take();

        return match (true) {
            $name === 'if' => $this->condition($tokens, $scope),
            in_array($name, $this->branches, true) => new Otherwise($this->condition($tokens, $scope)),
            $name === 'else' => self::otherwise($tokens),
            $name === 'for' => $this->loop($tokens, $scope),
            $name === 'set' => $this->assignment($tokens, $scope),
            default => null,
        };
    }

    /**
     * Read the tag of a part without a condition.
     *
     * @throws UnsupportedExpression
     */
    private static function otherwise(Tokens $tokens): Otherwise
    {
        $tokens->finish();

        return new Otherwise;
    }

    /**
     * Read the name and value of an assignment.
     *
     * @throws UnsupportedExpression
     */
    private function assignment(Tokens $tokens, Scope $scope): Assignment
    {
        $name = $tokens->takeName();

        $tokens->expect('=');

        $value = $this->expression($tokens, $scope)->assigned();

        $tokens->finish();

        return Assignment::to($name, $value, $scope) ?? throw new UnsupportedExpression;
    }

    /**
     * Split an expression into its sign and its body.
     *
     * @return array{string, string}
     */
    private function split(string $expression): array
    {
        preg_match("~^\{(?<sign>[{%#]){$this->sign}?\s*(?<body>.*?)\s*{$this->sign}?[}%#]}$~sD", Str::trim($expression), $match);

        return [$match['sign'] ?? '', $match['body'] ?? ''];
    }

    /**
     * Whether an expression has contents the language leaves alone.
     */
    private function isVerbatim(string $expression): bool
    {
        return Str::isMatch("~^\s*{$this->start()}.*{$this->end()}\s*$~sD", $expression);
    }

    /**
     * Contents that the language leaves alone.
     */
    private function verbatim(string $expression): string
    {
        return Str::of($expression)
            ->replaceMatches("~^\s*{$this->start()}(?:{$this->after('%}')})?~", '')
            ->replaceMatches("~{$this->before('\{%')}{$this->end($this->names())}\s*$~D", '')
            ->toString();
    }

    /**
     * Pattern of the tag that starts contents left alone.
     */
    private function start(): string
    {
        return "\{%{$this->sign}?\s*+(?<verbatim>{$this->names()})\s*+{$this->sign}?%}";
    }

    /**
     * Pattern of the tag that ends contents left alone.
     *
     * @param  string  $name  Pattern of its name, the same as the start by default.
     */
    private function end(string $name = '\k<verbatim>'): string
    {
        return "\{%{$this->sign}?\s*+end{$name}\s*+{$this->sign}?%}";
    }

    /**
     * Pattern of the names of tags around contents left alone.
     */
    private function names(): string
    {
        return '(?:'.Arr::join($this->verbatim, '|').')';
    }

    /**
     * Pattern of the spaces taken away before a delimiter.
     */
    private function before(string $delimiter): string
    {
        $patterns = Collection::make($this->spaces)
            ->reject(fn (string $spaces): bool => $spaces === '')
            ->map(fn (string $spaces, string $sign): string => "{$spaces}++(?={$delimiter}".preg_quote($sign, '~').')');

        return "(?:{$patterns->implode('|')})?+";
    }

    /**
     * Pattern of the spaces taken away after delimiters.
     */
    private function after(string ...$delimiters): string
    {
        return Collection::make($this->spaces)
            ->reject(fn (string $spaces): bool => $spaces === '')
            ->map(function (string $spaces, string $sign) use ($delimiters): string {
                $ends = Collection::make($delimiters)->map(fn (string $delimiter): string => preg_quote($sign, '~').$delimiter);

                return "(?<={$ends->implode('|')}){$spaces}++";
            })
            ->implode('|');
    }
}
