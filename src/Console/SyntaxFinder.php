<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Console;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Syntax;
use Bjnstnkvc\Mjml\Converter\Translation\Syntaxes\Handlebars;
use Bjnstnkvc\Mjml\Converter\Translation\Syntaxes\Jinja;
use Illuminate\Support\Str;

class SyntaxFinder
{
    /**
     * Classes of the template languages, by the name people pass.
     *
     * @var array<string, class-string<Syntax>>
     */
    private const array SYNTAXES = [
        'handlebars' => Handlebars::class,
        'jinja' => Jinja::class,
    ];

    /**
     * Names of all template languages.
     *
     * @return list<string>
     */
    public static function names(): array
    {
        return array_keys(self::SYNTAXES);
    }

    /**
     * Find a template language by its name.
     */
    public static function find(string $name): ?Syntax
    {
        $class = self::SYNTAXES[Str::lower($name)] ?? null;

        return $class === null ? null : new $class;
    }
}
