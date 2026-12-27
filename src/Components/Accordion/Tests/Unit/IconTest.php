<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Accordion\Tests\Unit;

use Bjnstnkvc\Mjml\Components\Accordion\Enums\Icon;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Arr;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;

class IconTest extends TestCase
{
    /**
     * Largest size of an icon, in bytes.
     */
    private const int LARGEST = 256;

    #[Test]
    #[TestWith([Icon::Plus, 'http://localhost/vendor/mjml/accordion/plus.png'])]
    #[TestWith([Icon::Minus, 'http://localhost/vendor/mjml/accordion/minus.png'])]
    #[TestWith([Icon::WhitePlus, 'http://localhost/vendor/mjml/accordion/plus-white.png'])]
    #[TestWith([Icon::WhiteMinus, 'http://localhost/vendor/mjml/accordion/minus-white.png'])]
    public function it_has_an_address(Icon $icon, string $expected): void
    {
        $this->assertSame($expected, $icon->url());
    }

    #[Test]
    #[TestWith([Icon::Plus])]
    #[TestWith([Icon::Minus])]
    #[TestWith([Icon::WhitePlus])]
    #[TestWith([Icon::WhiteMinus])]
    public function it_has_a_sharp_image_in_a_small_file(Icon $icon): void
    {
        $path = Icon::PACKAGE_FOLDER."/{$icon->value}.png";
        $size = getimagesize($path) ?: [];

        $this->assertSame([192, 192, IMAGETYPE_PNG], Arr::take($size, 3));
        $this->assertLessThan(self::LARGEST, filesize($path));
    }
}
