<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Accordion\Enums;

use Illuminate\Support\Facades\URL;

enum Icon: string
{
    case Plus = 'plus';
    case Minus = 'minus';
    case WhitePlus = 'plus-white';
    case WhiteMinus = 'minus-white';

    /**
     * Folder of the icons, in the public folder of the app.
     */
    public const string PUBLIC_FOLDER = 'vendor/mjml/accordion';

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
