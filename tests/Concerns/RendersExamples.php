<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Concerns;

use Bjnstnkvc\Mjml\MjmlServiceProvider;
use Bjnstnkvc\Mjml\Tests\Support\Markup;
use Bjnstnkvc\Mjml\View\ComponentFinder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

trait RendersExamples
{
    /**
     * Use the example components in place of the package's own.
     */
    protected function setUpRendersExamples(): void
    {
        $this->app?->instance(ComponentFinder::class, new ComponentFinder(
            $this->examples(),
            'Bjnstnkvc\\Mjml\\Tests\\Fixtures\\Examples',
        ));

        View::replaceNamespace('mjml', []);

        $this->app?->register(MjmlServiceProvider::class, true);

        Blade::anonymousComponentPath($this->examples('components'));
        View::addLocation($this->examples('components'));
    }

    /**
     * Path in the folder of the example components.
     */
    private function examples(string $path = ''): string
    {
        return Str::rtrim(dirname(__DIR__)."/Fixtures/Examples/{$path}", '/');
    }

    /**
     * Contents of a fixture.
     */
    private function fixture(string $name): string
    {
        return (string) file_get_contents($this->examples($name));
    }

    /**
     * Cells of the texts in an email, without meaningless differences.
     *
     * @return array<int, string>
     */
    private function texts(string $html): array
    {
        /** @var Collection<int, string> $cells */
        $cells = Str::matchAll('~<td\s[^>]*>\s*<div\s+style="font-family:[^>]*>[^<]*</div>\s*</td>~', $html);

        return $cells
            ->map(fn (string $cell): string => Markup::normalize($cell))
            ->all();
    }

    /**
     * Widths of the images in an email.
     *
     * @return array<int, int>
     */
    private function widths(string $html): array
    {
        /** @var Collection<int, string> $widths */
        $widths = Str::matchAll('~<img\b[^>]*\bwidth="(\d+)"~', $html);

        return $widths
            ->map(fn (string $width): int => (int) $width)
            ->all();
    }
}
