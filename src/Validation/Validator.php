<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Validation;

use Bjnstnkvc\Mjml\Exceptions\InvalidMarkup;
use Bjnstnkvc\Mjml\Validation\Enums\ValidationLevel;
use Bjnstnkvc\Mjml\View\Component;
use Bjnstnkvc\Mjml\View\Placeholders;
use Illuminate\Support\Arr;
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
    public static function check(Component $email, array $found = []): void
    {
        if (self::level()->isSkip()) {
            return;
        }

        $problems = [...$found, ...self::problems($email)];

        if ($email->contents('mj-body') === []) {
            $problems[] = Problem::with($email, 'mj-body is missing');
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
     * Problems of a component and everything inside it.
     *
     * @return list<Problem>
     */
    private static function problems(Component $component): array
    {
        $tag = $component->componentName;
        $children = $component->contents();

        $problems = [
            ...self::unknownAttributes($component),
            ...self::unknownElements($component),
        ];

        foreach ($children as $child) {
            if (Nesting::forbids($tag, $child->componentName)) {
                $problems[] = self::misplaced($child, $tag);
            }
        }

        foreach ($children as $child) {
            $problems = [...$problems, ...self::problems($child)];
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

        $names = Arr::join($attributes, ', ');
        $message = count($attributes) === 1
            ? "Attribute {$names} is illegal"
            : "Attributes {$names} are illegal";

        return [Problem::with($component, $message)];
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
            ->map(fn (string $element): Problem => Problem::with($component, "Element {$element} doesn't exist or is not registered"))
            ->all();
    }

    /**
     * Problem of a component that is in the wrong place.
     */
    private static function misplaced(Component $component, string $parent): Problem
    {
        $tag = $component->componentName;
        $parents = Arr::join(Nesting::parents($tag), ', ');

        return Problem::with($component, "{$tag} cannot be used inside {$parent}, only inside: {$parents}");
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
