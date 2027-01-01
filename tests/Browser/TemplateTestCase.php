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

    protected function mail(): string
    {
        return $this->find()->email($this->template());
    }

    /**
     * Name of the template the tests open.
     */
    abstract protected function template(): string;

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
    public function it_has_light_parts_in_its_logos_for_dark_mode(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/');

            /** @var list<string> $dark */
            $dark = $browser->script(<<<'JS'
                const columns = (image) => {
                    const canvas = document.createElement('canvas');
                    const [width, height] = [image.naturalWidth, image.naturalHeight];

                    canvas.width = width;
                    canvas.height = height;

                    const context = canvas.getContext('2d');

                    context.drawImage(image, 0, 0);

                    return Array.from({ length: width }, (_, left) => {
                        const { data } = context.getImageData(left, 0, 1, height);
                        const pixels = Array.from({ length: height }, (_, top) => data.slice(top * 4, top * 4 + 4));

                        return pixels.filter(([,,, alpha]) => alpha > 200);
                    });
                };

                const isLight = ([red, green, blue]) => (red + green + blue) / 3 > 128;

                const isDark = (image) => {
                    const visible = columns(image).filter((pixels) => pixels.length > 0);
                    const light = visible.filter((pixels) => pixels.some(isLight));

                    return light.length < visible.length / 2;
                };

                const logos = [...document.images].filter((image) => image.src.includes('/logo'));

                return logos.filter(isDark).map((image) => image.src);
                JS)[0];

            $this->assertSame([], $dark);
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

    #[Test]
    public function it_fits_less_room_than_the_window_has(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 1000)->visit('/');

            /** @var array{list<string>, int} $result */
            $result = $browser->script(<<<'JS'
                document.body.style.width = '400px';

                const columns = [...document.querySelectorAll('.mj-outlook-group-fix + .mj-outlook-group-fix')];

                const isBelow = (column) => {
                    const first = column.parentElement.firstElementChild.getBoundingClientRect();

                    return column.getBoundingClientRect().top >= first.bottom;
                };

                return [columns.filter(isBelow).map((column) => column.className), document.body.scrollWidth];
                JS)[0];

            $this->assertSame([[], 400], $result);
        });
    }

    #[Test]
    public function it_keeps_the_size_of_its_images_on_phones_without_style_tags(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 360)->visit('/');

            /** @var array{list<string>, int} $result */
            $result = $browser->script(<<<'JS'
                const images = [...document.images];
                const widths = images.map((image) => image.offsetWidth);

                document.querySelectorAll('style').forEach((style) => style.remove());
                document.body.style.margin = 0;

                const shown = images.filter((image) => image.offsetWidth > 0);
                const smaller = shown.filter((image) => image.offsetWidth < widths[images.indexOf(image)]);

                return [smaller.map((image) => image.src), document.documentElement.scrollWidth];
                JS)[0];

            $this->assertSame([[], 360], $result);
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
        return (new TemplateFinder)->find($this->template());
    }

    /**
     * Folder of the images, in the public folder of the app.
     */
    private function folder(): string
    {
        return Template::PUBLIC_FOLDER."/{$this->template()}";
    }
}
