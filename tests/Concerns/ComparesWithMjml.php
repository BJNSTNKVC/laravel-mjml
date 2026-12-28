<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Concerns;

use Bjnstnkvc\Mjml\Components\Social\Enums\Network;
use Bjnstnkvc\Mjml\Tests\Support\Markup;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

trait ComparesWithMjml
{
    /**
     * Address MJML loads the icons of social networks from.
     */
    private const string OFFICIAL_ICONS = 'https://www.mailjet.com/images/theme/v1/icons/ico-social/';

    /**
     * Assert that the components render a fixture as MJML does.
     */
    protected function assertMatchesMjml(string $fixture): void
    {
        $official = Str::replaceEnd('.mjml', '.html', $fixture);

        $this->assertFileExists($official, 'Generate the official output with "npm run fixtures".');

        $this->assertSameMarkup(
            (string) file_get_contents($official),
            Blade::render((string) file_get_contents($fixture), deleteCachedView: true),
        );
    }

    /**
     * Assert that two emails differ only in formatting.
     */
    protected function assertSameMarkup(string $expected, string $actual): void
    {
        $this->assertSame(Markup::normalize($expected), Markup::normalize($actual));
    }

    /**
     * Replace the addresses of MJML's icons with the package's.
     */
    protected function withOwnIcons(string $official): string
    {
        $folder = URL::asset(Network::PUBLIC_FOLDER);

        return Str::replace(self::OFFICIAL_ICONS, "{$folder}/", $official);
    }
}
