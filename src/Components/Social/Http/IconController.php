<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Social\Http;

use Bjnstnkvc\Mjml\Components\Social\Enums\Network;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class IconController
{
    /**
     * Send an icon the app has not published.
     */
    public function __invoke(string $icon): BinaryFileResponse
    {
        return response()->file(Network::PACKAGE_FOLDER."/{$icon}.png", [
            'Cache-Control' => 'public, max-age=2592000',
        ]);
    }
}
