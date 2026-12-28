<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Browser;

use Bjnstnkvc\Mjml\Console\TemplateFinder;
use Bjnstnkvc\Mjml\Console\Values\Template;
use Illuminate\Routing\Router;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

abstract class TemplateTestCase extends TestCase
{
    /**
     * Name of the template the tests open.
     */
    abstract protected function template(): string;

    #[Override]
    protected function mail(): string
    {
        return $this->find()->email($this->template());
    }

    /**
     * Serve the images of the template next to the email.
     *
     * @param  Router  $router
     */
    #[Override]
    protected function defineWebRoutes($router): void
    {
        parent::defineWebRoutes($router);

        foreach ($this->find()->images() as $image) {
            $router->get("{$this->folder()}/".basename($image), fn (): BinaryFileResponse => new BinaryFileResponse($image));
        }
    }

    #[Test]
    public function it_loads_all_of_its_images(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/');

            /** @var array<string, bool> $images */
            $images = $browser->driver->executeAsyncScript(<<<'JS'
                const done = arguments[arguments.length - 1];
                const images = [...document.images].map((image) => image.src);
                const backgrounds = [...document.querySelectorAll('[background]')].map((element) => element.getAttribute('background'));

                const load = (address) => new Promise((resolve) => {
                    const image = new Image();

                    image.onload = () => resolve([new URL(address).pathname, true]);
                    image.onerror = () => resolve([new URL(address).pathname, false]);
                    image.src = address;
                });

                Promise.all([...new Set([...images, ...backgrounds])].map(load)).then((results) => done(Object.fromEntries(results)));
                JS);

            foreach ($this->find()->images() as $image) {
                $this->assertArrayHasKey("/{$this->folder()}/".basename($image), $images);
            }

            $this->assertNotContains(false, $images);
        });
    }

    #[Test]
    public function it_never_gets_wider_than_the_screen(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 320)->visit('/');

            $this->assertSame(320, $browser->script('return document.documentElement.scrollWidth;')[0]);
        });
    }

    /**
     * Left edges of elements, and their distance below the first one.
     *
     * @return list<array{int, int}>
     */
    protected function places(Browser $browser, string $selector): array
    {
        /** @var list<array{int, int}> $places */
        $places = $browser->script(<<<JS
            const boxes = [...document.querySelectorAll('{$selector}')].map((element) => element.getBoundingClientRect());

            return boxes.map((box) => [Math.round(box.left), Math.round(box.top - boxes[0].top)]);
            JS)[0];

        return $places;
    }

    /**
     * Find the template among those of the package.
     */
    private function find(): Template
    {
        return (new TemplateFinder)->all()[$this->template()];
    }

    /**
     * Folder of the images, in the public folder of the app.
     */
    private function folder(): string
    {
        return Template::PUBLIC_FOLDER."/{$this->template()}";
    }
}
