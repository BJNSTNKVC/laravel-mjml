<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Exceptions;

use Bjnstnkvc\Mjml\Validation\Problem;
use Illuminate\Support\Collection;
use LogicException;

class InvalidMarkup extends LogicException
{
    /**
     * Create a new exception instance.
     *
     * @param  array<int, Problem>  $problems  Problems found in the email.
     */
    public function __construct(public readonly array $problems)
    {
        $lines = Collection::make($problems)
            ->map(fn (Problem $problem): string => $problem->toString())
            ->implode("\n");

        parent::__construct("The email has invalid markup:\n{$lines}");
    }
}
