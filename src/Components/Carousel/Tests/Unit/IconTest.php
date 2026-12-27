<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Carousel\Tests\Unit;

use Bjnstnkvc\Mjml\Components\Carousel\Enums\Icon;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Arr;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;

class IconTest extends TestCase
{
    /**
     * Largest size of an icon, in bytes.
     */
    private const int LARGEST = 512;

    #[Test]
    #[TestWith([Icon::Previous, 'http://localhost/vendor/mjml/carousel/previous.png'])]
    #[TestWith([Icon::Next, 'http://localhost/vendor/mjml/carousel/next.png'])]
    #[TestWith([Icon::WhitePrevious, 'http://localhost/vendor/mjml/carousel/previous-white.png'])]
    #[TestWith([Icon::WhiteNext, 'http://localhost/vendor/mjml/carousel/next-white.png'])]
    public function it_has_an_address(Icon $icon, string $expected): void
    {
        $this->assertSame($expected, $icon->url());
    }

    #[Test]
    #[TestWith([Icon::Previous])]
    #[TestWith([Icon::Next])]
    #[TestWith([Icon::WhitePrevious])]
    #[TestWith([Icon::WhiteNext])]
    public function it_has_a_sharp_image_in_a_small_file(Icon $icon): void
    {
        $path = Icon::PACKAGE_FOLDER."/{$icon->value}.png";
        $size = getimagesize($path) ?: [];

        $this->assertSame([192, 192, IMAGETYPE_PNG], Arr::take($size, 3));
        $this->assertLessThan(self::LARGEST, filesize($path));
    }
}
