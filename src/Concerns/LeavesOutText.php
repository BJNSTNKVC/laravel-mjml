<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Concerns;

use Bjnstnkvc\Mjml\View\Placeholders;
use Override;

trait LeavesOutText
{
    /**
     * Contents as Blade rendered them, without text and tags.
     */
    #[Override]
    protected function markup(): string
    {
        return app(Placeholders::class)->strip(parent::markup());
    }
}
