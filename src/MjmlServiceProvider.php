<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml;

use Bjnstnkvc\Mjml\Helpers\ComponentFinder;
use Bjnstnkvc\Mjml\View\Placeholders;
use Illuminate\Support\Facades\Blade;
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
        $this->app->scoped(Placeholders::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(ComponentFinder $components): void
    {
        $this->loadViewsFrom($components->views(), 'mjml');

        Blade::components($components->classes());
    }
}
