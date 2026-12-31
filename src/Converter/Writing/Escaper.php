<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Writing;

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
     * Pattern of the characters that attributes can't have in PHP.
     */
    private const string UNSAFE = '~[{}!@\'"\\\\<>]|(?<![^\s]):~';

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
     * Keep Blade from running anything in HTML or CSS.
     */
    public static function text(string $html): string
    {
        $code = Collection::make([self::BRACE, self::BRACKET, self::CALL, self::directive()])->implode('|');

        // Braces and signs right in front of code are part of the match, as Blade
        // would otherwise read them together with the echo that we write there.
        // Placeholders come first, so the ones that can stay whole will do so.
        $pattern = '~@*'.self::PLACEHOLDER."|(?<code>[@{]*?(?:{$code}))~is";

        return self::replace(
            $pattern,
            $html,
            fn (array $match): string => isset($match['code']) ? self::echo($match['code']) : "@{$match[0]}",
        );
    }

    /**
     * Keep Blade from running anything in a component's attribute.
     */
    public static function value(string $value): string
    {
        // Blade compiles these values twice, and the first time already takes away
        // the sign that keeps it from running a placeholder. Every component will
        // decode the entities in its attributes, so those do reach the readers.
        return self::replace(
            '~'.self::code().'~i',
            $value,
            fn (array $match): string => self::ENTITIES[$match[0]] ?? '',
        );
    }

    /**
     * Write part of a component's attribute as a PHP string.
     */
    public static function string(string $value): string
    {
        $escaped = self::replace(
            self::UNSAFE,
            $value,
            fn (array $match): string => '&#'.ord((string) $match[0]).';',
        );

        return "'{$escaped}'";
    }

    /**
     * Write characters as echoes that print them.
     */
    public static function echo(string $characters): string
    {
        return Str::replaceMatches('~.~', "{!! '$0' !!}", $characters) ?? $characters;
    }

    /**
     * Pattern of what starts code in a component's attribute.
     */
    private static function code(): string
    {
        return Collection::make([
            self::BRACE,
            self::directive(),
            '@(?=@*\{)',
            '(?<=\s):(?=\$\w|[\w.@-][\w:.@-]*=)',
            '\\\\',
            '<',
            '\?>',
        ])->implode('|');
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
