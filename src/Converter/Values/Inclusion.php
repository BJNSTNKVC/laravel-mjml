<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Values;

use Bjnstnkvc\Mjml\Converter\Enums\IncludeType;
use Bjnstnkvc\Mjml\Exceptions\InvalidMjml;

readonly class Inclusion
{
    /**
     * Create a new inclusion instance.
     *
     * @param  string  $path  Path of the file, as written.
     * @param  IncludeType  $type  What the file holds.
     * @param  bool  $isInline  Whether its CSS goes on the elements it matches.
     * @param  int|null  $line  Line of the file it is on.
     */
    private function __construct(
        public string $path,
        public IncludeType $type,
        public bool $isInline,
        public ?int $line,
    ) {
        //
    }

    /**
     * Read the attributes of an include.
     *
     * @param  array<array-key, string|null>  $attributes
     */
    public static function of(array $attributes, ?int $line = null): self
    {
        $path = $attributes['path'] ?? '';

        if ($path === '') {
            throw InvalidMjml::includeWithoutPath($line);
        }

        return new self(
            path: $path,
            type: IncludeType::tryFrom($attributes['type'] ?? '') ?? IncludeType::Mjml,
            isInline: ($attributes['css-inline'] ?? '') === 'inline',
            line: $line,
        );
    }

    /**
     * Path of the file, from the folder the include is in.
     */
    public function in(string $folder): string
    {
        return "{$folder}/".rawurldecode($this->path);
    }
}
