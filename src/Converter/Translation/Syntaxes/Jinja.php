<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Syntaxes;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Statement;
use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Syntax;
use Bjnstnkvc\Mjml\Converter\Translation\Expressions\JinjaExpression;
use Bjnstnkvc\Mjml\Converter\Translation\Expressions\Tokens;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Assignment;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Condition;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Literal;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Loop;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Note;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Otherwise;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Output;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Formula;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Role;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Scope;
use Bjnstnkvc\Mjml\Exceptions\UnsupportedExpression;
use Illuminate\Support\Str;

readonly class Jinja implements Syntax
{
    /**
     * Pattern of spaces, those that never break included.
     */
    private const string SPACES = '(?:\s|\xC2\xA0)++';

    /**
     * Pattern of a tag of MJML, which expressions don't have.
     */
    private const string TAG = '</?mj';

    /**
     * Pattern of a text between quotes.
     */
    private const string QUOTED = '(?:"(?:(?!'.self::TAG.')[^"\\\\]|\\\\.)*+"|\'(?:(?!'.self::TAG.')[^\'\\\\]|\\\\.)*+\')';

    /**
     * Pattern of the tag that starts contents Jinja leaves alone.
     */
    private const string RAW = '\{%[-+]?\s*+raw\s*+-?%}';

    /**
     * Pattern of the tag that ends contents Jinja leaves alone.
     */
    private const string ENDRAW = '\{%[-+]?\s*+endraw\s*+[-+]?%}';

    /**
     * Pattern of the parts of an expression.
     */
    private const string PARTS = '~^\{(?<sign>[{%#])[-+]?\s*(?<body>.*?)\s*[-+]?[}%#]}$~sD';

    /**
     * Tags that have contents and an end.
     */
    private const array BLOCKS = [
        'autoescape',
        'block',
        'call',
        'filter',
        'for',
        'if',
        'macro',
        'raw',
        'trans',
        'with',
    ];

    /**
     * Name of the template language.
     */
    public function name(): string
    {
        return 'Jinja';
    }

    /**
     * Pattern that finds each expression, with its delimiters.
     */
    public function pattern(): string
    {
        // Quotes and braces inside an expression can hold the very signs that end one,
        // so these are read as a whole first. An expression with a mistake in it ends
        // at the first sign that could, as long as it stays between the same tags.
        $contents = '(?:'.self::QUOTED.'|(?<braces>\{(?:'.self::QUOTED.'|[^"\'{}]|(?&braces))*+})|(?!%s)(?!'.self::TAG.')[^"\'{}])*+';
        $rest = '(?:(?!\{[{%#]|'.self::TAG.').)*?';

        $variable = Str::replace(['braces', '%s'], ['variable', '-?}}'], $contents);
        $block = Str::replace(['braces', '%s'], ['block', '[-+]?%}'], $contents);

        return '~(?:'.self::SPACES.'(?=\{[{%#]-))?+(?:'
            .self::RAW.'(?:(?!'.self::TAG.'|'.self::ENDRAW.').)*+'.self::ENDRAW
            .'|\{#.*?#}'
            ."|\{\{(?:{$variable}-?}}|{$rest}}})"
            ."|\{%(?:{$block}[-+]?%}|{$rest}%})"
            .')(?:(?<=-}}|-%}|-#})'.self::SPACES.')?+~s';
    }

    /**
     * Part an expression has in a block.
     */
    public function role(string $expression): Role
    {
        [$sign, $body] = self::split($expression);

        if ($sign !== '%' || self::isRaw($expression)) {
            return Role::standsAlone();
        }

        $tag = Str::match('~^\w+~', $body);

        return match (true) {
            in_array($tag, ['elif', 'else'], true) => Role::continues(),
            in_array($tag, self::BLOCKS, true), self::isCapture($body) => Role::opens($tag),
            $tag === 'set' => Role::assigns(),
            Str::startsWith($tag, 'end') => Role::closes(Str::after($tag, 'end')),
            default => Role::standsAlone(),
        };
    }

    /**
     * Translate an expression, unless it is not supported.
     */
    public function translate(string $expression, Scope $scope): ?Statement
    {
        [$sign, $body] = self::split($expression);

        if ($sign === '#') {
            return new Note(" {$body} ");
        }

        if (self::isRaw($expression)) {
            return new Literal(self::raw($expression));
        }

        try {
            return $sign === '%' ? self::tag($body, $scope) : self::output(Tokens::read($body), $scope);
        } catch (UnsupportedExpression) {
            return null;
        }
    }

    /**
     * Split an expression into its sign and its body.
     *
     * @return array{string, string}
     */
    private static function split(string $expression): array
    {
        preg_match(self::PARTS, Str::trim($expression), $match);

        return [$match['sign'] ?? '', $match['body'] ?? ''];
    }

    /**
     * Whether a tag stores its contents in a variable.
     */
    private static function isCapture(string $body): bool
    {
        return Str::isMatch('~^set\s+\w+\s*(?:\|.*)?$~sD', $body);
    }

    /**
     * Whether an expression has contents that Jinja leaves alone.
     */
    private static function isRaw(string $expression): bool
    {
        return Str::isMatch('~^\s*'.self::RAW.'.*'.self::ENDRAW.'\s*$~sD', $expression);
    }

    /**
     * Contents that Jinja leaves alone.
     */
    private static function raw(string $expression): string
    {
        return Str::of($expression)
            ->replaceMatches('~^\s*'.self::RAW.'(?:(?<=-%})'.self::SPACES.')?~', '')
            ->replaceMatches('~(?:'.self::SPACES.'(?=\{%-))?'.self::ENDRAW.'\s*$~D', '')
            ->toString();
    }

    /**
     * Translate a tag.
     *
     * @throws UnsupportedExpression
     */
    private static function tag(string $body, Scope $scope): ?Statement
    {
        $tokens = Tokens::read($body);

        return match ($tokens->take()) {
            'if' => self::condition($tokens, $scope),
            'elif' => new Otherwise(self::condition($tokens, $scope)),
            'else' => self::otherwise($tokens),
            'for' => self::loop($tokens, $scope),
            'set' => self::assignment($tokens, $scope),
            default => null,
        };
    }

    /**
     * Read the condition of a tag.
     *
     * @throws UnsupportedExpression
     */
    private static function condition(Tokens $tokens, Scope $scope): Condition
    {
        $value = (new JinjaExpression($tokens, $scope))->value();

        $tokens->finish();

        return Condition::that($value, $scope);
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
     * Read the names, list and condition of a loop.
     *
     * @throws UnsupportedExpression
     */
    private static function loop(Tokens $tokens, Scope $scope): Loop
    {
        $expression = new JinjaExpression($tokens, $scope);

        $item = $tokens->takeName();
        $key = null;

        if ($tokens->skip(',')) {
            [$key, $item] = [$item, $tokens->takeName()];
        }

        $tokens->expect('in');

        $list = $key === null ? $expression->either() : $expression->pairs();
        $loop = Loop::over($list, $scope, $item, $key, mayTakeKeys: $key === null);

        if ($tokens->skip('if')) {
            $loop = $loop->filter(self::condition($tokens, $loop->scope->withoutLoops()));
        }

        $tokens->finish();

        return $loop;
    }

    /**
     * Read the name and value of an assignment.
     *
     * @throws UnsupportedExpression
     */
    private static function assignment(Tokens $tokens, Scope $scope): Assignment
    {
        $name = $tokens->takeName();

        $tokens->expect('=');

        $value = (new JinjaExpression($tokens, $scope))->value();

        $tokens->finish();

        return Assignment::to($name, $value, $scope) ?? throw new UnsupportedExpression;
    }

    /**
     * Read an expression that prints a value.
     *
     * @throws UnsupportedExpression
     */
    private static function output(Tokens $tokens, Scope $scope): Statement
    {
        $isHtml = $tokens->drop('|', 'safe');
        $isEscaped = ! $isHtml && ($tokens->drop('|', 'e') || $tokens->drop('|', 'escape'));

        $expression = new JinjaExpression($tokens, $scope);
        $value = $isHtml || $isEscaped ? $expression->filtered() : $expression->value();

        $tokens->finish();

        if ($value->isUnprintable()) {
            throw new UnsupportedExpression;
        }

        $text = $value instanceof Formula ? $value->text : null;
        $isPlain = $text !== null && ! Str::isMatch('~[<>&"\']~', $text);

        return $isPlain ? new Literal($text) : new Output($value, $isHtml);
    }
}
