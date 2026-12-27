<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Css;

use Bjnstnkvc\Mjml\Helpers\Attributes;
use Bjnstnkvc\Mjml\Helpers\Html;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Element
{
    /**
     * Tags readers don't see.
     */
    private const array HIDDEN = ['head', 'title', 'base', 'link', 'style', 'meta', 'script', 'noscript'];

    /**
     * Tags with a width and height attribute.
     */
    private const array SIZED = ['table', 'td', 'th', 'img'];

    /**
     * Tags tables consist of.
     */
    private const array TABLE = ['table', 'th', 'tr', 'td', 'caption', 'colgroup', 'col', 'thead', 'tbody', 'tfoot'];

    /**
     * Attributes of tables that do the same as a property.
     */
    private const array ATTRIBUTES = [
        'background-color' => 'bgcolor',
        'background-image' => 'background',
        'text-align' => 'align',
        'vertical-align' => 'valign',
    ];

    /**
     * Pattern of an attribute.
     */
    private const string ATTRIBUTE = '~(?<name>[^\s"\'<>/=]+)(?:\s*=\s*(?:"(?<double>[^"]*)"|\'(?<single>[^\']*)\'|(?<bare>[^\s"\'>]+)))?~';

    /**
     * Declarations that count, by property.
     *
     * @var array<string, non-empty-list<Declaration>>
     */
    private array $declarations = [];

    /**
     * Values of the added attributes, by lower case name.
     *
     * @var array<array-key, string>
     */
    private array $added = [];

    /**
     * Added attribute names as written, by lower case name.
     *
     * @var array<array-key, string>
     */
    private array $names = [];

    /**
     * Whether a rule matched the element.
     */
    private bool $matched = false;

    /**
     * Create a new element.
     *
     * @param  string  $name  Name of the tag, in lower case.
     * @param  string  $tag  Opening tag as written.
     * @param  Element|null  $parent  Element this one is in.
     */
    public function __construct(
        public readonly string $name,
        private readonly string $tag,
        public readonly ?Element $parent = null,
    ) {
        //
    }

    /**
     * Attributes of the tag, by name in lower case.
     *
     * @return array<array-key, string>
     */
    public function attributes(): array
    {
        preg_match_all(self::ATTRIBUTE, $this->written(), $matches, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);

        $attributes = [];

        foreach ($matches as $match) {
            $value = $match['double'] ?? $match['single'] ?? $match['bare'] ?? '';

            $attributes[Str::lower((string) $match['name'])] ??= Attributes::decode($value);
        }

        return array_replace($attributes, $this->added);
    }

    /**
     * Give the tag an attribute, over the one it has.
     */
    public function set(string $name, string $value): void
    {
        $key = Str::lower($name);

        $this->added[$key] = $value;
        $this->names[$key] = $name;
    }

    /**
     * Add the declarations of a rule that matches.
     */
    public function apply(Rule $rule): void
    {
        if (in_array($this->name, self::HIDDEN, true)) {
            return;
        }

        if (! $this->matched) {
            $this->matched = true;
            $this->add(Declaration::ofAttribute($this->attributes()['style'] ?? ''));
        }

        $this->add($rule->declarations);
    }

    /**
     * Opening tag with the attributes and styles that count.
     */
    public function toHtml(): string
    {
        if (! $this->matched && $this->added === []) {
            return $this->tag;
        }

        $styles = $this->matched ? $this->styleAttributes() : [];

        return $this->write(array_replace($this->added, $styles));
    }

    /**
     * Keep the declarations that count more than those before them.
     *
     * @param  list<Declaration>  $declarations
     */
    private function add(array $declarations): void
    {
        $added = [];

        foreach ($declarations as $declaration) {
            $name = $declaration->name;
            $current = $this->declarations[$name] ?? [];
            $last = Arr::last($current);

            if ($last !== null && $last->weight > $declaration->weight) {
                continue;
            }

            // Setting a property twice in one rule gives email clients that don't know
            // the second value the first one to fall back on. We will keep them both,
            // while a value from another rule takes the place of all before it.
            $this->declarations[$name] = isset($added[$name]) ? [...$current, $declaration] : [$declaration];

            $added[$name] = true;
        }
    }

    /**
     * Attributes that hold the styles that count.
     *
     * @return array<string, string>
     */
    private function styleAttributes(): array
    {
        return Collection::make([
            'style' => $this->style(),
            'width' => $this->size('width'),
            'height' => $this->size('height'),
            ...$this->tableAttributes(),
        ])->filter(fn (?string $value): bool => $value !== null)->all();
    }

    /**
     * Inline style with the declarations that count.
     */
    private function style(): ?string
    {
        $style = Collection::make($this->declarations)
            ->flatMap(fn (array $declarations): array => $declarations)
            ->reject(fn (Declaration $declaration): bool => $declaration->name === 'content' || Str::startsWith($declaration->name, '--'))
            ->sort(fn (Declaration $a, Declaration $b): int => $a->weight <=> $b->weight)
            ->map(fn (Declaration $declaration): string => "{$declaration->name}: {$this->resolve($declaration->value)};")
            ->implode(' ');

        return $style === '' ? null : Str::replace('"', "'", $style);
    }

    /**
     * Width or height for the attribute of the same name.
     */
    private function size(string $property): ?string
    {
        $value = $this->value($property);

        if ($value === null || ! in_array($this->name, self::SIZED, true)) {
            return null;
        }

        if (Str::contains($value, ['px', 'auto'])) {
            return Str::replaceFirst('px', '', $value);
        }

        return $this->name !== 'img' && Str::contains($value, '%') ? $value : null;
    }

    /**
     * Attributes that do the same as the styles of a table.
     *
     * @return array<string, string>
     */
    private function tableAttributes(): array
    {
        if (! in_array($this->name, self::TABLE, true)) {
            return [];
        }

        $attributes = [];

        foreach (self::ATTRIBUTES as $property => $attribute) {
            $value = $this->value($property);

            if ($value === null || Str::contains($value, ['linear-gradient(', 'radial-gradient('], ignoreCase: true)) {
                continue;
            }

            $attributes[$attribute] = (string) Str::replaceMatches('~^url\(\s*(["\']?)([^"\']+?)\1\s*\)$~D', '$2', $value);
        }

        return $attributes;
    }

    /**
     * Value of a property, with variables filled in.
     */
    private function value(string $property): ?string
    {
        $value = $this->declared($property);

        return $value === null ? null : $this->resolve($value);
    }

    /**
     * Last value a property was given.
     */
    private function declared(string $property): ?string
    {
        $declarations = $this->declarations[$property] ?? [];

        return Arr::last($declarations)?->value;
    }

    /**
     * Fill in the variables of a value.
     *
     * @param  list<string>  $seen
     */
    private function resolve(string $value, array $seen = []): string
    {
        return (string) preg_replace_callback(
            '~\bvar\(\s*(--[^\s,()]+)\s*(?:,\s*((?:[^()]++|\((?2)\))*+))?\)~i',
            function (array $match) use ($seen): string {
                $name = $match[1];
                $variable = in_array($name, $seen, true) ? null : $this->variable($name);

                return match (true) {
                    $variable !== null => $this->resolve($variable, [...$seen, $name]),
                    isset($match[2]) => $this->resolve(Str::trim($match[2], Html::SPACES), [...$seen, $name]),
                    default => $match[0],
                };
            },
            $value,
        );
    }

    /**
     * Value of a variable, set here or further outwards.
     */
    private function variable(string $name): ?string
    {
        return $this->declared($name) ?? $this->parent?->variable($name);
    }

    /**
     * Write attributes in the tag, over those it has.
     *
     * @param  array<array-key, string>  $attributes
     */
    private function write(array $attributes): string
    {
        $escaped = Collection::make($attributes)
            ->map(fn (string $value): string => htmlspecialchars($value, ENT_COMPAT | ENT_SUBSTITUTE));

        $written = (string) preg_replace_callback(
            self::ATTRIBUTE,
            function (array $match) use ($escaped): string {
                $key = Str::lower($match['name']);
                $name = $this->names[$key] ?? $key;

                return $escaped->has($key) ? "{$name}=\"{$escaped->pull($key)}\"" : $match[0];
            },
            $this->written(),
        );

        $added = $escaped
            ->map(function (string $value, int|string $key): string {
                $name = $this->names[$key] ?? $key;

                return " {$name}=\"{$value}\"";
            })
            ->implode('');

        $name = Str::substr($this->tag, 0, Str::length($this->name) + 1);
        $open = (string) Str::replaceMatches('~(?<![^\s"\'])/$~D', '', $written);
        $slash = $open === $written ? '' : ' /';

        return $name.Str::rtrim($open, Html::SPACES)."{$added}{$slash}>";
    }

    /**
     * Part of the tag after its name.
     */
    private function written(): string
    {
        return (string) Str::replaceMatches('~^<[\w:-]+|>$~D', '', $this->tag);
    }
}
