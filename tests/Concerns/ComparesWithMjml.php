<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Concerns;

use Bjnstnkvc\Mjml\Tests\Support\Markup;
use Illuminate\Support\Facades\Blade;

trait ComparesWithMjml
{
    /**
     * Assert that the components render a fixture as MJML does.
     */
    protected function assertMatchesMjml(string $fixture): void
    {
        $official = (string) preg_replace('~\.mjml$~', '.html', $fixture);

        $this->assertFileExists($official, 'Generate the official output with "npm run fixtures".');

        $this->assertSameMarkup(
            (string) file_get_contents($official),
            Blade::render($this->components((string) file_get_contents($fixture)), deleteCachedView: true),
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
     * Turn MJML tags into the package's components.
     */
    private function components(string $mjml): string
    {
        return (string) preg_replace('~<(/?)(?=mjml\b|mj-)~', '<$1x-', $mjml);
    }
}
