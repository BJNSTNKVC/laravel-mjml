<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Accordion\Http;

use Bjnstnkvc\Mjml\Components\Accordion\Enums\Icon;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class IconController
{
    /**
     * Send an icon the app has not published.
     */
    public function __invoke(string $icon): BinaryFileResponse
    {
        return new BinaryFileResponse(Icon::PACKAGE_FOLDER."/{$icon}.png", headers: [
            'Cache-Control' => 'public, max-age=2592000',
        ]);
    }
}
