<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Title\View\Components;

use Bjnstnkvc\Mjml\Helpers\Attributes;
use Bjnstnkvc\Mjml\View\HeadComponent;

class Title extends HeadComponent
{
    /**
     * Title of the email, without entities.
     */
    public function text(): string
    {
        $content = $this->content();

        return Attributes::decode($content);
    }
}
