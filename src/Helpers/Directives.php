<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Helpers;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Str;
use Illuminate\View\Compilers\BladeCompiler;
use ReflectionClass;
use ReflectionMethod;

class Directives
{
    /**
     * Pattern of the names of all directives Blade knows.
     */
    public static function pattern(): string
    {
        $methods = (new ReflectionClass(BladeCompiler::class))->getMethods();

        $names = Collection::make($methods)
            ->map(fn (ReflectionMethod $method): string => $method->getName())
            ->filter(fn (string $name): bool => Str::isMatch('~^compile\w~', $name))
            ->map(fn (string $name): string => Str::after($name, 'compile'))
            ->merge(array_keys(Blade::getCustomDirectives()))
            ->map(fn (string $name): string => preg_quote($name, '~'))
            ->implode('|');

        return "(?:{$names})";
    }
}
