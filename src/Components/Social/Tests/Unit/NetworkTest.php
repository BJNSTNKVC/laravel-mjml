<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Social\Tests\Unit;

use Bjnstnkvc\Mjml\Components\Social\Enums\Network;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Arr;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class NetworkTest extends TestCase
{
    /**
     * Largest size of an icon, in bytes.
     */
    private const int LARGEST = 2048;

    #[Test]
    #[DataProvider('networks')]
    public function it_has_an_icon_and_a_color(Network $network, string $icon, string $color): void
    {
        $this->assertSame($icon, $network->icon());
        $this->assertSame("http://localhost/vendor/mjml/social/{$icon}.png", $network->iconUrl());
        $this->assertSame($color, $network->color());
    }

    #[Test]
    public function it_has_sharp_icons_in_small_files(): void
    {
        foreach (Network::cases() as $network) {
            $path = Network::PACKAGE_FOLDER."/{$network->icon()}.png";
            $size = getimagesize($path) ?: [];

            $this->assertSame([192, 192, IMAGETYPE_PNG], Arr::take($size, 3));
            $this->assertLessThan(self::LARGEST, filesize($path));
        }
    }

    #[Test]
    #[DataProvider('links')]
    public function it_shares_an_address(Network $network, string $expected): void
    {
        $this->assertSame($expected, $network->share('https://example.com'));
    }

    /**
     * Networks, with the file and color of their icon.
     *
     * @return array<string, array{Network, string, string}>
     */
    public static function networks(): array
    {
        return [
            'Facebook' => [Network::Facebook, 'facebook', '#3b5998'],
            'Twitter' => [Network::Twitter, 'twitter', '#55acee'],
            'X' => [Network::X, 'twitter-x', '#000000'],
            'Google' => [Network::Google, 'google-plus', '#dc4e41'],
            'Pinterest' => [Network::Pinterest, 'pinterest', '#bd081c'],
            'LinkedIn' => [Network::LinkedIn, 'linkedin', '#0077b5'],
            'Instagram' => [Network::Instagram, 'instagram', '#3f729b'],
            'web' => [Network::Web, 'web', '#4BADE9'],
            'Snapchat' => [Network::Snapchat, 'snapchat', '#FFFA54'],
            'YouTube' => [Network::YouTube, 'youtube', '#EB3323'],
            'Tumblr' => [Network::Tumblr, 'tumblr', '#344356'],
            'GitHub' => [Network::GitHub, 'github', '#000000'],
            'Xing' => [Network::Xing, 'xing', '#296366'],
            'Vimeo' => [Network::Vimeo, 'vimeo', '#53B4E7'],
            'Medium' => [Network::Medium, 'medium', '#000000'],
            'SoundCloud' => [Network::SoundCloud, 'soundcloud', '#EF7F31'],
            'Dribbble' => [Network::Dribbble, 'dribbble', '#D95988'],
        ];
    }

    /**
     * Networks, with the link that shares an address on them.
     *
     * @return array<string, array{Network, string}>
     */
    public static function links(): array
    {
        return [
            'Facebook' => [Network::Facebook, 'https://www.facebook.com/sharer/sharer.php?u=https://example.com'],
            'Twitter' => [Network::Twitter, 'https://twitter.com/intent/tweet?url=https://example.com'],
            'X' => [Network::X, 'https://twitter.com/intent/tweet?url=https://example.com'],
            'Google' => [Network::Google, 'https://plus.google.com/share?url=https://example.com'],
            'Pinterest' => [Network::Pinterest, 'https://pinterest.com/pin/create/button/?url=https://example.com&media=&description='],
            'LinkedIn' => [Network::LinkedIn, 'https://www.linkedin.com/shareArticle?mini=true&url=https://example.com&title=&summary=&source='],
            'Tumblr' => [Network::Tumblr, 'https://www.tumblr.com/widgets/share/tool?canonicalUrl=https://example.com'],
            'Xing' => [Network::Xing, 'https://www.xing.com/app/user?op=share&url=https://example.com'],
            'network without sharing' => [Network::GitHub, 'https://example.com'],
        ];
    }
}
