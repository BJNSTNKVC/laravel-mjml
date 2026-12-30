<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature;

use Bjnstnkvc\Mjml\Components\Accordion\Enums\Icon as AccordionIcon;
use Bjnstnkvc\Mjml\Components\Carousel\Enums\Icon as CarouselIcon;
use Bjnstnkvc\Mjml\Components\Social\Enums\Network;
use Bjnstnkvc\Mjml\MjmlServiceProvider;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Bjnstnkvc\Mjml\View\ComponentFinder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Finder\SplFileInfo;

class MjmlServiceProviderTest extends TestCase
{
    #[Test]
    public function it_registers_the_service_provider(): void
    {
        $this->assertNotNull($this->app);
        $this->assertArrayHasKey(MjmlServiceProvider::class, $this->app->getLoadedProviders());
    }

    #[Test]
    public function it_publishes_its_configuration(): void
    {
        $paths = MjmlServiceProvider::pathsToPublish(MjmlServiceProvider::class, 'mjml-config');

        $this->assertTrue(Config::get('mjml.tags'));
        $this->assertSame('soft', Config::get('mjml.validation'));
        $this->assertSame([App::configPath('mjml.php')], array_values($paths));
        $this->assertFileExists((string) array_key_first($paths));
    }

    #[Test]
    public function it_completes_the_default_theme_of_the_app(): void
    {
        Config::set('mjml.themes', ['default' => ['primary' => '#7c2d12'], 'winter' => ['primary' => '#0c4a6e']]);

        $this->app?->register(MjmlServiceProvider::class, true);

        $this->assertSame(['primary' => '#0c4a6e'], Config::array('mjml.themes.winter'));
        $this->assertSame([
            'primary' => '#7c2d12',
            'accent' => '#c2410c',
            'text' => '#525252',
            'font' => 'Helvetica, Arial, sans-serif',
            'attributes' => [],
        ], Config::array('mjml.themes.default'));
    }

    #[Test]
    #[DataProvider('tags')]
    public function it_publishes_the_icons_of_its_components(string $tag): void
    {
        $folder = sys_get_temp_dir().'/mjml-'.Str::random();

        $this->app?->usePublicPath($folder);
        $this->app?->register(MjmlServiceProvider::class, true);

        Artisan::call('vendor:publish', ['--tag' => $tag]);

        $published = Arr::map(File::allFiles("{$folder}/vendor/mjml"), fn (SplFileInfo $file): string => $file->getRelativePathname());

        File::deleteDirectory($folder);

        $icons = [
            ...Arr::map(AccordionIcon::cases(), fn (AccordionIcon $icon): string => "accordion/{$icon->value}.png"),
            ...Arr::map(CarouselIcon::cases(), fn (CarouselIcon $icon): string => "carousel/{$icon->value}.png"),
            ...Arr::map(Network::cases(), fn (Network $network): string => "social/{$network->icon()}.png"),
        ];

        $this->assertEqualsCanonicalizing($icons, $published);
    }

    #[Test]
    public function it_renders_components_from_their_own_folders(): void
    {
        $this->app?->instance(ComponentFinder::class, new ComponentFinder(
            __DIR__.'/../Fixtures/Modules',
            'Bjnstnkvc\\Mjml\\Tests\\Fixtures\\Modules',
        ));

        View::replaceNamespace('mjml', []);

        $this->app?->register(MjmlServiceProvider::class, true);

        $this->assertTrue(View::exists('mjml::panel-item'));
        $this->assertSame(
            '<main><ul><li>John Doe</li></ul></main>',
            Str::replaceMatches('~\s+(?=<)|(?<=>)\s+~', '', Blade::render(
                '<x-mjml><x-mj-panel><x-mj-panel-item>John Doe</x-mj-panel-item></x-mj-panel></x-mjml>',
                deleteCachedView: true,
            )),
        );
    }

    /**
     * Tags that publish the assets.
     *
     * @return array<string, array{string}>
     */
    public static function tags(): array
    {
        return [
            'of the package' => ['mjml-assets'],
            'of every package' => ['laravel-assets'],
        ];
    }
}
