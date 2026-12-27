<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Values;

use Bjnstnkvc\Mjml\Exceptions\InvalidMjml;
use Bjnstnkvc\Mjml\Validation\Problem;

readonly class Conversion
{
    /**
     * Create a new conversion instance.
     *
     * @param  Source  $source  File that was read.
     * @param  string|null  $blade  Contents of the email it became.
     * @param  array<int, Problem>  $problems  Mistakes the file could be read with.
     * @param  list<Expression>  $expressions  Expressions that stay as they are.
     * @param  list<string>  $variables  Names of the variables the email needs.
     * @param  list<string>  $missing  Tags the app has no component for.
     * @param  InvalidMjml|null  $failure  Reason it could not be read.
     */
    public function __construct(
        public Source $source,
        public ?string $blade = null,
        public array $problems = [],
        public array $expressions = [],
        public array $variables = [],
        public array $missing = [],
        public ?InvalidMjml $failure = null,
    ) {
        //
    }

    /**
     * Whether the file has something to look at.
     */
    public function needsAttention(): bool
    {
        return $this->failure instanceof InvalidMjml || $this->problems !== [] || $this->expressions !== [];
    }
}
