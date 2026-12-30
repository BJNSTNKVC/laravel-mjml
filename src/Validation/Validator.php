<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Validation;

use Bjnstnkvc\Mjml\Exceptions\InvalidMarkup;
use Bjnstnkvc\Mjml\Validation\Enums\ValidationLevel;
use Bjnstnkvc\Mjml\View\Component;
use Bjnstnkvc\Mjml\View\Placeholders;
use Bjnstnkvc\Mjml\View\Theme;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;

class Validator
{
    /**
     * Check the components of an email before it renders.
     *
     * @param  list<Problem>  $found  Problems found in it before.
     */
    public static function check(Component $email, Theme $theme, array $found = []): void
    {
        if (self::level()->isSkip()) {
            return;
        }

        $problems = [...$found, ...self::theme($email, $theme), ...self::problems($email, $theme)];

        if ($email->contents('mj-body') === []) {
            $problems[] = Problem::with($email, Message::missingBody());
        }

        self::report($problems);
    }

    /**
     * Check finished HTML for components that never rendered.
     */
    public static function sent(string $html, Placeholders $placeholders): void
    {
        if (self::level()->isSkip()) {
            return;
        }

        $problems = [];

        foreach ($placeholders->split($html) as $part) {
            if ($part instanceof Component) {
                $problems[] = Problem::with($part, "{$part->componentName} cannot be used without mjml around it");
            }
        }

        self::report($problems);
    }

    /**
     * Problems of the theme itself.
     *
     * @return list<Problem>
     */
    private static function theme(Component $email, Theme $theme): array
    {
        if (! $theme->exists()) {
            return [Problem::with($email, Message::unknownTheme($theme->name))];
        }

        $defaults = Collection::make($theme->attributes)
            ->flatten()
            ->filter(fn (mixed $value): bool => is_string($value))
            ->implode("\n");

        return self::missingValues($email, $theme, $theme->missing($defaults));
    }

    /**
     * Problems of a component and everything inside it.
     *
     * @return list<Problem>
     */
    private static function problems(Component $component, Theme $theme): array
    {
        $tag = $component->componentName;
        $children = $component->contents();

        $problems = [
            ...self::unknownAttributes($component),
            ...self::unknownElements($component),
            ...self::missingValues($component, $theme, $component->missing($theme)),
        ];

        foreach ($children as $child) {
            if (Nesting::forbids($tag, $child->componentName)) {
                $problems[] = self::misplaced($child, $tag);
            }
        }

        foreach ($children as $child) {
            $problems = [...$problems, ...self::problems($child, $theme)];
        }

        return $problems;
    }

    /**
     * Problem of the attributes a component doesn't have.
     *
     * @return list<Problem>
     */
    private static function unknownAttributes(Component $component): array
    {
        $attributes = $component->unknownAttributes();

        // The components for all tags and for classes take the attributes of every
        // other component, so theirs can't be checked. Neither can we tell what
        // a component that is not part of MJML does with the ones it is given.
        if ($attributes === [] || Nesting::lacks($component->componentName)) {
            return [];
        }

        return [Problem::with($component, Message::unknownAttributes($attributes))];
    }

    /**
     * Problems of the HTML tags a component leaves out.
     *
     * @return array<int, Problem>
     */
    private static function unknownElements(Component $component): array
    {
        if (Nesting::takesHtml($component->componentName)) {
            return [];
        }

        return Collection::make($component->elements())
            ->map(fn (string $element): Problem => Problem::with($component, Message::unknownElement($element)))
            ->all();
    }

    /**
     * Problem of the values a component needs and its theme lacks.
     *
     * @param  array<int, string>  $names
     * @return list<Problem>
     */
    private static function missingValues(Component $component, Theme $theme, array $names): array
    {
        return $names === [] ? [] : [Problem::with($component, Message::missingValues($names, $theme->name))];
    }

    /**
     * Problem of a component that is in the wrong place.
     */
    private static function misplaced(Component $component, string $parent): Problem
    {
        return Problem::with($component, Message::misplaced($component->componentName, $parent));
    }

    /**
     * Throw or log the problems, each of them once.
     *
     * @param  list<Problem>  $problems
     */
    private static function report(array $problems): void
    {
        if ($problems === []) {
            return;
        }

        $unique = Collection::make($problems)
            ->unique(fn (Problem $problem): string => $problem->toString())
            ->values()
            ->all();

        $exception = new InvalidMarkup($unique);

        if (self::level()->isStrict()) {
            throw $exception;
        }

        Log::warning($exception->getMessage());
    }

    /**
     * How strict the app wants the checks to be.
     */
    private static function level(): ValidationLevel
    {
        return ValidationLevel::from(Config::string('mjml.validation'));
    }
}
