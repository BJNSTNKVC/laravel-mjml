<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml;

use Bjnstnkvc\Mjml\Components\Accordion\Enums\Icon as AccordionIcon;
use Bjnstnkvc\Mjml\Components\Carousel\Enums\Icon as CarouselIcon;
use Bjnstnkvc\Mjml\Components\Social\Enums\Network;
use Bjnstnkvc\Mjml\Console\Commands\ConvertCommand;
use Bjnstnkvc\Mjml\Console\Commands\TemplateCommand;
use Bjnstnkvc\Mjml\Helpers\Tags;
use Bjnstnkvc\Mjml\Validation\Validator;
use Bjnstnkvc\Mjml\View\ComponentFinder;
use Bjnstnkvc\Mjml\View\Placeholders;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Override;

class MjmlServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    #[Override]
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/mjml.php', 'mjml');
        $this->completeTheme();

        $this->app->scoped(Placeholders::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(ComponentFinder $components): void
    {
        $this->loadViewsFrom($components->views(), 'mjml');
        $this->loadRoutesFrom(__DIR__.'/../routes/mjml.php');

        Blade::components($components->classes());
        Blade::prepareStringsForCompilationUsing(fn (string $blade): string => Tags::prefix($blade));

        $this->commands([ConvertCommand::class, TemplateCommand::class]);

        $this->publishes([__DIR__.'/../config/mjml.php' => $this->app->configPath('mjml.php')], 'mjml-config');
        $this->publishes([
            AccordionIcon::PACKAGE_FOLDER => $this->app->publicPath(AccordionIcon::PUBLIC_FOLDER),
            CarouselIcon::PACKAGE_FOLDER => $this->app->publicPath(CarouselIcon::PUBLIC_FOLDER),
            Network::PACKAGE_FOLDER => $this->app->publicPath(Network::PUBLIC_FOLDER),
        ], ['mjml-assets', 'laravel-assets']);

        Event::listen(function (MessageSending $event): void {
            $html = $event->message->getHtmlBody();

            Validator::sent(is_string($html) ? $html : '', App::make(Placeholders::class));
        });
    }

    /**
     * Add the values the app leaves out of the default theme.
     */
    private function completeTheme(): void
    {
        /** @var array{themes: array{default: array<string, mixed>}} $package */
        $package = require __DIR__.'/../config/mjml.php';

        // Laravel only merges the first level of the configuration, so an app with
        // a single value in its theme would lose the others. The ready-made ones
        // need all of them, which is why we will put those missing back here.
        Config::set('mjml.themes.default', [...$package['themes']['default'], ...Config::array('mjml.themes.default', [])]);
    }
}
