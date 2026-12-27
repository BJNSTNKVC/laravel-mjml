<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Values;

readonly class Variable
{
    /**
     * Names that PHP, Laravel or another language uses itself.
     */
    private const string RESERVED = '(?-i:(?:this|app|message|component|GLOBALS|else|end)\b|_)';

    /**
     * Pattern of a variable, with a path to a value in it.
     */
    private const string REFERENCE = '\s*+\$?(?!'.self::RESERVED.')[a-z_]\w*+(?:\.[\w-]++)*+\s*+';

    /**
     * Pattern of a placeholder with only a variable.
     */
    public const string PATTERN = '(?:'
        .'\{\{\{'.self::REFERENCE.'}}}'
        .'|\{\{'.self::REFERENCE.'}}'
        .'|\{!!'.self::REFERENCE.'!!})';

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
        private bool $isHtml,
    ) {
        //
    }

    /**
     * Read the variable of a placeholder.
     */
    public static function parse(string $placeholder): ?self
    {
        if (preg_match('~^'.self::PATTERN.'$~Di', $placeholder) !== 1) {
            return null;
        }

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
}
