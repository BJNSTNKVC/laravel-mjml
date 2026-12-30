<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation\Statements;

use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Statement;
use Illuminate\Support\Str;
use Override;

readonly class Note extends Statement
{
    /**
     * Create a new note instance.
     *
     * @param  string  $text  Text that only stays in the view.
     */
    public function __construct(private string $text)
    {
        //
    }

    #[Override]
    public function toBlade(): string
    {
        $contents = Str::replaceMatches(['~--}}~', '~@(?=(?:end)?verbatim|endphp)~'], ['-- }}', '@ '], $this->text);

        return "{{--{$contents}--}}";
    }
}
