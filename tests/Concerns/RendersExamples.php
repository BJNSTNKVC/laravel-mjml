<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Concerns;

use Bjnstnkvc\Mjml\Helpers\ComponentFinder;
use Bjnstnkvc\Mjml\MjmlServiceProvider;
use Bjnstnkvc\Mjml\Tests\Fixtures\Examples\Named\MjClass;
use Bjnstnkvc\Mjml\Tests\Support\Markup;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;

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

        // PHP reserves the word "Class", so this component cannot be named after its
        // tag like the others. The finder would give it the wrong tag because of
        // that, so we will register the component by hand with the right one.
        Blade::component(MjClass::class, 'mj-class');
        Blade::anonymousComponentPath($this->examples('components'));
        View::addLocation($this->examples('components'));
    }

    /**
     * Path in the folder of the example components.
     */
    private function examples(string $path = ''): string
    {
        return rtrim(dirname(__DIR__)."/Fixtures/Examples/{$path}", '/');
    }

    /**
     * Contents of a fixture.
     */
    private function fixture(string $name): string
    {
        return (string) file_get_contents($this->examples($name));
    }

    /**
     * Render Blade markup.
     *
     * @param  array<string, mixed>  $data
     */
    private function html(string $blade, array $data = []): string
    {
        return trim(Blade::render($blade, $data, deleteCachedView: true));
    }

    /**
     * Cells of the texts in an email, without meaningless differences.
     *
     * @return list<string>
     */
    private function texts(string $html): array
    {
        preg_match_all('~<td\s[^>]*>\s*<div\s+style="font-family:[^>]*>[^<]*</div>\s*</td>~', $html, $matches);

        return array_map(Markup::normalize(...), $matches[0]);
    }

    /**
     * Widths of the images in an email.
     *
     * @return list<int>
     */
    private function widths(string $html): array
    {
        preg_match_all('~<img\b[^>]*\bwidth="(\d+)"~', $html, $matches);

        return array_map(intval(...), $matches[1]);
    }
}
