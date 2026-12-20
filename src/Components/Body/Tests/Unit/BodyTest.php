<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Body\Tests\Unit;

use Bjnstnkvc\Mjml\Components\Body\View\Components\Body;
use Bjnstnkvc\Mjml\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class BodyTest extends TestCase
{
    #[Test]
    public function it_has_the_defaults_of_mjml(): void
    {
        $body = Body::resolve([]);

        $this->assertSame(
            [null, null, null, '600px'],
            [$body->backgroundColor, $body->cssClass, $body->id, $body->width],
        );
    }

    #[Test]
    #[DataProvider('colors')]
    public function it_accepts_a_background_color(?string $color, ?string $expected): void
    {
        $this->assertSame($expected, Body::resolve(['backgroundColor' => $color])->backgroundColor);
    }

    #[Test]
    public function it_accepts_css_classes(): void
    {
        $this->assertSame('email wide', Body::resolve(['cssClass' => 'email wide'])->cssClass);
    }

    #[Test]
    public function it_accepts_an_id(): void
    {
        $this->assertSame('email', Body::resolve(['id' => 'email'])->id);
    }

    #[Test]
    #[DataProvider('widths')]
    public function it_leaves_its_width_for_the_components_inside(string|int|null $width, float $expected): void
    {
        $this->assertSame($expected, Body::resolve(['width' => $width])->innerWidth());
    }

    /**
     * Colors given and the one used.
     *
     * @return array<string, array{string|null, string|null}>
     */
    public static function colors(): array
    {
        return [
            'none' => [null, null],
            'empty' => ['', ''],
            'short' => ['#abc', '#aabbcc'],
            'long' => ['#f4f4f4', '#f4f4f4'],
            'name' => ['whitesmoke', 'whitesmoke'],
        ];
    }

    /**
     * Widths given and the space left, in pixels.
     *
     * @return array<string, array{string|int|null, float}>
     */
    public static function widths(): array
    {
        return [
            'none' => [null, 600.0],
            'pixels' => ['700px', 700.0],
            'decimals' => ['600.5px', 600.5],
            'without a unit' => ['500', 500.0],
            'number' => [500, 500.0],
        ];
    }
}
