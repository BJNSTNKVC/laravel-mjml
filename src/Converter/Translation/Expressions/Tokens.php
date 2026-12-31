<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Expressions;

use Bjnstnkvc\Mjml\Exceptions\UnsupportedExpression;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class Tokens
{
    /**
     * Pattern of a text between quotes.
     */
    public const string QUOTED = '(?:"(?:[^"\\\\]|\\\\.)*+"|\'(?:[^\'\\\\]|\\\\.)*+\')';

    /**
     * Pattern of a number without needless zeros in front.
     */
    private const string NUMBER = '(?:(?<!\.)(?:0|[1-9]\d{0,14})\.\d{1,15}|0|[1-9]\d{0,17})(?!\d)';

    /**
     * Pattern of a name.
     */
    private const string NAME = '[^\W\d]\w*+';

    /**
     * Pattern of an operator or another sign.
     */
    private const string SIGN = '<=>|[=!]==|\?\?|\?:|\?\.|\.\.|=>|//|\*\*|[=!<>]=|[-+*/%\~<>=()\[\]{}.,:|?]';

    /**
     * Place of the token that is next.
     */
    private int $position = 0;

    /**
     * Create a new tokens instance.
     *
     * @param  list<string>  $tokens
     */
    private function __construct(private array $tokens)
    {
        //
    }

    /**
     * Read the tokens of an expression.
     *
     * @throws UnsupportedExpression
     */
    public static function read(string $expression): self
    {
        $pattern = Arr::join([self::QUOTED, self::NUMBER, self::NAME, self::SIGN], '|');

        preg_match_all("~\G\s*+({$pattern})~su", $expression, $matches);

        $length = strlen(Arr::join($matches[0], ''));

        if (Str::isMatch('~\S~u', substr($expression, $length))) {
            throw new UnsupportedExpression;
        }

        return new self($matches[1]);
    }

    /**
     * Whether a token is a text between quotes.
     */
    public static function isQuoted(string $token): bool
    {
        return Str::startsWith($token, ['"', "'"]);
    }

    /**
     * Whether a token is a number.
     */
    public static function isNumber(string $token): bool
    {
        return Str::isMatch('~^\d~', $token);
    }

    /**
     * Whether a token is a name.
     */
    public static function isName(string $token): bool
    {
        return Str::isMatch('~^'.self::NAME.'$~Du', $token);
    }

    /**
     * Whether these tokens come next.
     */
    public function follow(string ...$tokens): bool
    {
        return array_slice($this->tokens, $this->position, count($tokens)) === array_values($tokens);
    }

    /**
     * Token that is next, or comes a few after it.
     */
    public function next(int $offset = 0): ?string
    {
        return $this->tokens[$this->position + $offset] ?? null;
    }

    /**
     * Take the next token.
     *
     * @throws UnsupportedExpression
     */
    public function take(): string
    {
        $token = $this->next() ?? throw new UnsupportedExpression;

        $this->position++;

        return $token;
    }

    /**
     * Take the next token, when it is one of these.
     */
    public function takeOneOf(string ...$tokens): ?string
    {
        return in_array($this->next(), $tokens, true) ? $this->take() : null;
    }

    /**
     * Take the next token, which has to be a name.
     *
     * @throws UnsupportedExpression
     */
    public function takeName(): string
    {
        $token = $this->take();

        return self::isName($token) ? $token : throw new UnsupportedExpression;
    }

    /**
     * Go past these tokens, when they come next.
     */
    public function skip(string ...$tokens): bool
    {
        if (! $this->follow(...$tokens)) {
            return false;
        }

        $this->position += count($tokens);

        return true;
    }

    /**
     * Go past a token that has to come next.
     *
     * @throws UnsupportedExpression
     */
    public function expect(string $token): void
    {
        if (! $this->skip($token)) {
            throw new UnsupportedExpression;
        }
    }

    /**
     * Require that no tokens are left.
     *
     * @throws UnsupportedExpression
     */
    public function finish(): void
    {
        if ($this->next() !== null) {
            throw new UnsupportedExpression;
        }
    }

    /**
     * Take these tokens off the end, when they are there.
     */
    public function drop(string ...$tokens): bool
    {
        $length = count($this->tokens) - count($tokens);

        if (array_slice($this->tokens, max(0, $length)) !== array_values($tokens)) {
            return false;
        }

        $this->tokens = array_slice($this->tokens, 0, $length);

        return true;
    }
}
