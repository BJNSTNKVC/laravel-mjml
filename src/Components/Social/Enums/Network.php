<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Social\Enums;

use Illuminate\Support\Facades\URL;

enum Network: string
{
    case Facebook = 'facebook';
    case Twitter = 'twitter';
    case X = 'x';
    case Google = 'google';
    case Pinterest = 'pinterest';
    case LinkedIn = 'linkedin';
    case Instagram = 'instagram';
    case Web = 'web';
    case Snapchat = 'snapchat';
    case YouTube = 'youtube';
    case Tumblr = 'tumblr';
    case GitHub = 'github';
    case Xing = 'xing';
    case Vimeo = 'vimeo';
    case Medium = 'medium';
    case SoundCloud = 'soundcloud';
    case Dribbble = 'dribbble';

    /**
     * Folder of the icons, in the public folder of the app.
     */
    public const string PUBLIC_FOLDER = 'vendor/mjml/social';

    /**
     * Folder of the icons, in the package.
     */
    public const string PACKAGE_FOLDER = __DIR__.'/../resources/images';

    /**
     * Name of the icon's file, without its extension.
     */
    public function icon(): string
    {
        return match ($this) {
            self::X => 'twitter-x',
            self::Google => 'google-plus',
            default => $this->value,
        };
    }

    /**
     * Address of the icon.
     */
    public function iconUrl(): string
    {
        return URL::asset(self::PUBLIC_FOLDER."/{$this->icon()}.png");
    }

    /**
     * Color behind the icon.
     */
    public function color(): string
    {
        return match ($this) {
            self::Facebook => '#3b5998',
            self::Twitter => '#55acee',
            self::X, self::GitHub, self::Medium => '#000000',
            self::Google => '#dc4e41',
            self::Pinterest => '#bd081c',
            self::LinkedIn => '#0077b5',
            self::Instagram => '#3f729b',
            self::Web => '#4BADE9',
            self::Snapchat => '#FFFA54',
            self::YouTube => '#EB3323',
            self::Tumblr => '#344356',
            self::Xing => '#296366',
            self::Vimeo => '#53B4E7',
            self::SoundCloud => '#EF7F31',
            self::Dribbble => '#D95988',
        };
    }

    /**
     * Link that shares an address, or the address itself.
     */
    public function share(string $address): string
    {
        return match ($this) {
            self::Facebook => "https://www.facebook.com/sharer/sharer.php?u={$address}",
            self::Twitter, self::X => "https://twitter.com/intent/tweet?url={$address}",
            self::Google => "https://plus.google.com/share?url={$address}",
            self::Pinterest => "https://pinterest.com/pin/create/button/?url={$address}&media=&description=",
            self::LinkedIn => "https://www.linkedin.com/shareArticle?mini=true&url={$address}&title=&summary=&source=",
            self::Tumblr => "https://www.tumblr.com/widgets/share/tool?canonicalUrl={$address}",
            self::Xing => "https://www.xing.com/app/user?op=share&url={$address}",
            default => $address,
        };
    }
}
