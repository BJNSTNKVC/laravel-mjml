<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Carousel\Enums;

use Illuminate\Support\Facades\URL;

enum Icon: string
{
    case Previous = 'previous';
    case Next = 'next';
    case WhitePrevious = 'previous-white';
    case WhiteNext = 'next-white';

    /**
     * Folder of the icons, in the public folder of the app.
     */
    public const string PUBLIC_FOLDER = 'vendor/mjml/carousel';

    /**
     * Folder of the icons, in the package.
     */
    public const string PACKAGE_FOLDER = __DIR__.'/../resources/images';

    /**
     * Address of the icon.
     */
    public function url(): string
    {
        return URL::asset(self::PUBLIC_FOLDER."/{$this->value}.png");
    }
}
