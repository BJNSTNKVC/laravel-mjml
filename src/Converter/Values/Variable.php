<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Values;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;

readonly class Variable
{
    /**
     * Names that PHP, Laravel or another language uses itself.
     */
    private const string RESERVED = '(?-i:(?:this|app|message|component|GLOBALS|else|end)\b|_)';

    /**
     * Pattern of a variable, with a path to a value in it.
     */
    private const string REFERENCE = '\s*+\$?[a-z_]\w*+(?:\.[\w-]++)*+\s*+';

    /**
     * Pattern of a placeholder with only a variable.
     */
    public const string PLACEHOLDER = '(?:'
        .'\{\{\{'.self::REFERENCE.'}}}'
        .'|\{\{'.self::REFERENCE.'}}'
        .'|\{!!'.self::REFERENCE.'!!})';

    /**
     * Pattern of a placeholder that a view can fill in.
     */
    public const string PATTERN = '(?!\{(?:\{\{?|!!)\s*+\$?'.self::RESERVED.')'.self::PLACEHOLDER;

    /**
     * Create a new variable instance.
     *
     * @param  string  $name  Name of the variable in the view.
     * @param  string  $key  Path to the value in it, with dots.
     * @param  bool  $isHtml  Whether the value is printed without escaping.
     */
    private function __construct(
        public string $name,
        private string $key,
        public bool $isHtml,
    ) {
        //
    }

    /**
     * Whether a view can have a variable with a name.
     */
    public static function accepts(string $name): bool
    {
        return Str::isMatch('~^(?!'.self::RESERVED.')[a-z_]\w*$~Di', $name);
    }

    /**
     * Read the variable of a placeholder for a view.
     */
    public static function parse(string $placeholder): ?self
    {
        return preg_match('~^'.self::PATTERN.'$~Di', $placeholder) === 1 ? self::read($placeholder) : null;
    }

    /**
     * Names of the variables a view can fill in.
     *
     * @return list<string>
     */
    public static function names(string $contents): array
    {
        preg_match_all('~'.self::PATTERN.'~i', $contents, $matches);

        $names = Collection::make($matches[0])
            ->map(fn (string $placeholder): string => self::read($placeholder)->name)
            ->unique();

        return array_values($names->all());
    }

    /**
     * Read the variable of a placeholder, with any name.
     */
    public static function read(string $placeholder): self
    {
        preg_match('~(?<name>\w+)(?:\.(?<key>[\w.-]+))?~', $placeholder, $match);

        return new self(
            name: $match['name'] ?? '',
            key: $match['key'] ?? '',
            isHtml: preg_match('~^\{(?:\{\{|!!)~', $placeholder) === 1,
        );
    }

    /**
     * Write the variable as an echo of Blade.
     */
    public function toBlade(): string
    {
        $value = $this->key === '' ? "\${$this->name}" : "data_get(\${$this->name}, '{$this->key}')";

        return $this->isHtml ? "{!! {$value} !!}" : "{{ {$value} }}";
    }

    /**
     * Find the value of the variable.
     *
     * @param  array<array-key, mixed>  $data  Values of variables, by name.
     */
    public function value(array $data): mixed
    {
        $value = $data[$this->name] ?? null;

        return $this->key === '' ? $value : data_get($value, $this->key);
    }
}
