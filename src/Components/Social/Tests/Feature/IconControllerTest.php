<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Social\Tests\Feature;

use Bjnstnkvc\Mjml\Components\Social\Enums\Network;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Arr;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;

class IconControllerTest extends TestCase
{
    #[Test]
    #[DataProvider('networks')]
    public function it_serves_the_icon_of_a_network(Network $network): void
    {
        $this->get($network->iconUrl())
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('Cache-Control', 'max-age=2592000, public')
            ->assertStreamedContent((string) file_get_contents(Network::PACKAGE_FOLDER."/{$network->icon()}.png"));
    }

    #[Test]
    #[TestWith(['freddie.png'])]
    #[TestWith(['x.png'])]
    #[TestWith(['web.svg'])]
    #[TestWith(['../images/web.png'])]
    #[TestWith([''])]
    public function it_serves_nothing_else(string $file): void
    {
        $this->get("/vendor/mjml/social/{$file}")->assertNotFound();
    }

    /**
     * Networks the package has an icon for.
     *
     * @return array<string, array{Network}>
     */
    public static function networks(): array
    {
        return Arr::mapWithKeys(Network::cases(), fn (Network $network): array => [$network->value => [$network]]);
    }
}
