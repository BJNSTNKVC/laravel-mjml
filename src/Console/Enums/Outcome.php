<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Console\Enums;

enum Outcome
{
    case Converted;
    case Skipped;
    case Failed;
}
