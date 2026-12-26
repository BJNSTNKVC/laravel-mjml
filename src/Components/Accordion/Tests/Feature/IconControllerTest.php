<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Accordion\Tests\Feature;

use Bjnstnkvc\Mjml\Components\Accordion\Enums\Icon;
use Bjnstnkvc\Mjml\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;

class IconControllerTest extends TestCase
{
    #[Test]
    #[TestWith([Icon::Plus])]
    #[TestWith([Icon::Minus])]
    #[TestWith([Icon::WhitePlus])]
    #[TestWith([Icon::WhiteMinus])]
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
    #[TestWith(['plus.svg'])]
    #[TestWith(['../images/plus.png'])]
    #[TestWith([''])]
    public function it_serves_nothing_else(string $file): void
    {
        $this->get("/vendor/mjml/accordion/{$file}")->assertNotFound();
    }
}
