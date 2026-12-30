<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\View;

use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;

readonly class Theme
{
    /**
     * Theme that completes all others.
     */
    public const string BASE = 'default';

    /**
     * Pattern of a place for a value.
     */
    private const string PATTERN = '~var\(\s*--theme-(?<name>[\w-]+)\s*(?:,\s*(?<fallback>(?:[^()]|\([^()]*\))*))?\)~';

    /**
     * Create a new theme instance.
     *
     * @param  string  $name  Name in the configuration.
     * @param  array<array-key, string>  $values  Colors, fonts and other values by name.
     * @param  array<string, array<string, mixed>>  $attributes  Default attributes by tag.
     */
    private function __construct(
        public string $name,
        private array $values,
        public array $attributes,
    ) {
        //
    }

    /**
     * Theme of an email.
     */
    public static function of(Component $email): self
    {
        $name = $email->written()['theme'] ?? '';

        return self::named(is_string($name) && $name !== '' ? $name : Config::string('mjml.theme'));
    }

    /**
     * Whether the app has the theme.
     */
    public function exists(): bool
    {
        return Arr::exists(Config::array('mjml.themes'), $this->name);
    }

    /**
     * Put values in the places a text has for them.
     */
    public function fill(string $text): string
    {
        return preg_replace_callback(
            self::PATTERN,
            fn (array $match): string => $this->values[$match['name']] ?? $match['fallback'] ?? $match[0],
            $text,
        ) ?? $text;
    }

    /**
     * Names of the values a text needs and the theme lacks.
     *
     * @return array<int, string>
     */
    public function missing(string $text): array
    {
        preg_match_all(self::PATTERN, $text, $matches, PREG_SET_ORDER);

        return Collection::make($matches)
            ->reject(fn (array $match): bool => isset($match['fallback']) || isset($this->values[$match['name']]))
            ->map(fn (array $match): string => $match['name'])
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Theme with a name, on top of the base.
     */
    private static function named(string $name): self
    {
        $values = [];
        $attributes = [];

        foreach ([self::BASE, $name] as $layer) {
            $theme = Config::array('mjml.themes')[$layer] ?? [];

            foreach (is_array($theme) ? $theme : [] as $key => $value) {
                if ($key === 'attributes' && is_array($value)) {
                    $attributes = array_replace_recursive($attributes, Arr::where($value, fn (mixed $given): bool => is_array($given)));
                } elseif (is_scalar($value)) {
                    $values[$key] = self::printable((string) $value);
                }
            }
        }

        /** @var array<string, array<string, mixed>> $attributes */
        return new self($name, $values, $attributes);
    }

    /**
     * Write a value so it fits in attributes and CSS alike.
     */
    private static function printable(string $value): string
    {
        // A value ends up in the CSS of the head, but also in inline styles between
        // double quotes. We will write its own quotes as single ones, as those are
        // fine in both, and leave out the brackets that could end either of them.
        return Str::replace(['"', '<', '>'], ["'", '', ''], $value);
    }
}
