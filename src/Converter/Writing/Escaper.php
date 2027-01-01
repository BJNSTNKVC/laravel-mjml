<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Writing;

use Bjnstnkvc\Mjml\Converter\Values\Variable;
use Bjnstnkvc\Mjml\Exceptions\InvalidMjml;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Str;
use Illuminate\View\Compilers\BladeCompiler;
use ReflectionClass;
use ReflectionMethod;

class Escaper
{
    /**
     * Pattern of the start of a component.
     */
    private const string COMPONENT = '<\s*+/?\s*+(?:mjml|mj-|x[-:])';

    /**
     * Pattern of the bracket of a component or of PHP.
     */
    private const string BRACKET = '(?='.self::COMPONENT.'|<\?)<';

    /**
     * Pattern of what a placeholder has between its braces.
     */
    private const string EXPRESSION = '(?!\{|--|!!)(?:(?!\{\{|}}|\{!!|!!}|@\w|'.self::BRACKET.').)++';

    /**
     * Pattern of a placeholder that Blade can print as it is.
     */
    private const string PLACEHOLDER = '(?:'
        .'\{\{'.self::EXPRESSION.'}}'
        .'|\{\{\{'.self::EXPRESSION.'}}}'
        .'|\{!!'.self::EXPRESSION.'!!})';

    /**
     * Pattern of a brace that opens an echo of Blade.
     */
    private const string BRACE = '\{(?=\{|!!)';

    /**
     * Pattern of the directives Blade also finds inside words.
     */
    private const string BLOCK = '(?:end)?verbatim|endphp|(?:class|style)\(';

    /**
     * Pattern of a sign that Blade could read on after.
     */
    private const string CALL = '(?<!\w)@(?=\w+(?:::\w+)?[ \t]*+\((?!(?:[^()\'"`#/<?\\\\]|/(?![/*]))*+\)))';

    /**
     * Characters that start code, and their entities.
     */
    private const array ENTITIES = [
        '\\' => '&#92;',
        '<' => '&lt;',
        '?>' => '?&gt;',
        '{' => '&#123;',
        '@' => '&#64;',
        ':' => '&#58;',
    ];

    /**
     * Fill in the variables of HTML or CSS, and nothing else.
     *
     * @param  bool  $withVariables  Whether variables are filled in.
     */
    public static function html(string $html, bool $withVariables = true): string
    {
        $code = Collection::make([self::BRACE, self::BRACKET, self::CALL, self::directive()])->implode('|');

        // Braces and signs right in front of code are part of the match, as Blade
        // would otherwise read them together with the echo that we write there.
        // Placeholders come first, so the ones that can stay whole will do so.
        $pattern = '~(?<signs>@*)(?<placeholder>'.self::PLACEHOLDER.")|(?<code>[@{]*?(?:{$code}))~is";

        return self::replace($pattern, $html, function (array $match) use ($withVariables): string {
            if (isset($match['code'])) {
                return self::echo($match['code']);
            }

            $variable = $withVariables ? Variable::parse($match['placeholder'] ?? '') : null;

            return $variable instanceof Variable
                ? self::echo($match['signs'] ?? '').$variable->toBlade()
                : "@{$match[0]}";
        });
    }

    /**
     * Fill in the variables of a component's attribute, and nothing else.
     */
    public static function attribute(string $value): string
    {
        $code = Collection::make([
            self::BRACE,
            self::directive(),
            '@(?=@*\{)',
            '(?<=\s):(?=\$\w|[\w.@-][\w:.@-]*=)',
            '\\\\',
            '<',
            '\?>',
        ])->implode('|');

        // Blade compiles these values twice, and the first time already takes away
        // the sign that keeps it from running a placeholder. Every component will
        // decode the entities in its attributes, so those do reach the readers.
        $pattern = '~'.Variable::PATTERN."|{$code}~i";

        return self::replace(
            $pattern,
            $value,
            fn (array $match): string => self::ENTITIES[$match[0]] ?? Variable::parse((string) $match[0])?->toBlade() ?? '',
        );
    }

    /**
     * Whether Blade finds components in HTML.
     */
    public static function findsComponents(string $html): bool
    {
        return Str::isMatch('~'.self::COMPONENT.'~i', $html);
    }

    /**
     * Whether Blade finds no components in HTML.
     */
    public static function findsNoComponents(string $html): bool
    {
        return ! self::findsComponents($html);
    }

    /**
     * Replace what a pattern finds.
     *
     * @param  callable(array<array-key, string|null>): string  $callback  Writes what takes the place of a match.
     */
    private static function replace(string $pattern, string $contents, callable $callback): string
    {
        return preg_replace_callback($pattern, $callback, $contents, flags: PREG_UNMATCHED_AS_NULL)
            ?? throw InvalidMjml::unreadable();
    }

    /**
     * Write characters as echoes that print them.
     */
    private static function echo(string $characters): string
    {
        return Str::replaceMatches('~.~', "{!! '$0' !!}", $characters) ?? $characters;
    }

    /**
     * Pattern of the sign in front of a directive.
     */
    private static function directive(): string
    {
        $methods = (new ReflectionClass(BladeCompiler::class))->getMethods();

        $names = Collection::make($methods)
            ->map(fn (ReflectionMethod $method): string => $method->getName())
            ->filter(fn (string $name): bool => Str::isMatch('~^compile\w~', $name))
            ->map(fn (string $name): string => Str::after($name, 'compile'))
            ->merge(array_keys(Blade::getCustomDirectives()))
            ->map(fn (string $name): string => preg_quote($name, '~'))
            ->implode('|');

        return '@(?=@+\w|'.self::BLOCK.")|(?<!\w)@(?=(?:{$names})(?!\w))";
    }
}
