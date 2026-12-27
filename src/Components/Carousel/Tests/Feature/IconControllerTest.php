<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Carousel\Tests\Feature;

use Bjnstnkvc\Mjml\Components\Carousel\Enums\Icon;
use Bjnstnkvc\Mjml\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;

class IconControllerTest extends TestCase
{
    #[Test]
    #[TestWith([Icon::Previous])]
    #[TestWith([Icon::Next])]
    #[TestWith([Icon::WhitePrevious])]
    #[TestWith([Icon::WhiteNext])]
    public function it_serves_an_icon(Icon $icon): void
    {
        $this->get($icon->url())
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('Cache-Control', 'max-age=2592000, public')
            ->assertStreamedContent((string) file_get_contents(Icon::PACKAGE_FOLDER."/{$icon->value}.png"));
    }

    #[Test]
    #[TestWith(['freddie.png'])]
    #[TestWith(['previous.svg'])]
    #[TestWith(['../images/previous.png'])]
    #[TestWith([''])]
    public function it_serves_nothing_else(string $file): void
    {
        $this->get("/vendor/mjml/carousel/{$file}")->assertNotFound();
    }
}
