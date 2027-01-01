<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Values;

use Bjnstnkvc\Mjml\Exceptions\InvalidMjml;
use Bjnstnkvc\Mjml\Helpers\Directives;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

readonly class Expression
{
    /**
     * Pattern of a placeholder, with any pairs of braces in it.
     */
    private const string PLACEHOLDER = '\{\{(?:[^{}]++|(?<braces>\{(?:[^{}]++|(?&braces))*+}))*+}}';

    /**
     * Pattern of a placeholder that prints HTML.
     */
    private const string HTML = '\{!!(?:(?!\{!!|!!}).)*+!!}';

    /**
     * Pattern of a tag in Twig, Liquid and the like.
     */
    private const string TAG = '\{%(?:(?!\{%|%}).)*+%}';

    /**
     * Pattern of a comment in those languages.
     */
    private const string COMMENT = '\{#(?:(?!\{#|#}).)*+#}';

    /**
     * Pattern of a tag in ERB, EJS and the like.
     */
    private const string SCRIPT = '<%(?:(?!<%|%>).)*+%>';

    /**
     * Pattern of a tag of PHP.
     */
    private const string PHP = '<\?(?:php\b|=)(?:(?!<\?|\?>).)*+\?>';

    /**
     * Pattern of what a directive has between its parentheses.
     */
    private const string ARGUMENTS = '(?<arguments>\((?:[^()]++|(?&arguments))*+\))';

    /**
     * Create a new expression instance.
     *
     * @param  string  $text  Expression as written, with its braces.
     * @param  int  $line  Line of the file it starts on.
     * @param  Variable|null  $variable  Variable it prints, when it does nothing else.
     */
    private function __construct(
        public string $text,
        public int $line,
        public ?Variable $variable,
    ) {
        //
    }

    /**
     * Find the different expressions in a file.
     *
     * @return list<self>
     */
    public static function all(string $contents): array
    {
        if (preg_match_all(self::pattern(), $contents, $matches, PREG_OFFSET_CAPTURE) === false) {
            throw InvalidMjml::unreadable();
        }

        $expressions = Collection::make($matches[0])
            ->map(fn (array $match): self => new self(
                text: Str::squish($match[0]),
                line: substr_count($contents, "\n", 0, $match[1]) + 1,
                variable: Variable::parse($match[0]),
            ))
            ->unique('text');

        return array_values($expressions->all());
    }

    /**
     * Pattern of what Blade and other template languages run.
     */
    private static function pattern(): string
    {
        $patterns = [self::PLACEHOLDER, self::HTML, self::TAG, self::COMMENT, self::SCRIPT, self::PHP, self::directive()];

        return '~'.Collection::make($patterns)->implode('|').'~is';
    }

    /**
     * Pattern of a directive that can't be a plain word.
     */
    private static function directive(): string
    {
        $names = Directives::pattern();

        return "(?<![\w@])@(?:{$names}[ \t]*+".self::ARGUMENTS."|(?:else|(?=end){$names})(?!\w))";
    }
}
