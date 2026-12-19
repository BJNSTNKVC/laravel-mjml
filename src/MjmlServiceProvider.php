<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml;

use Bjnstnkvc\Mjml\Helpers\ComponentFinder;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class MjmlServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap services.
     */
    public function boot(ComponentFinder $components): void
    {
        $this->loadViewsFrom($components->views(), 'mjml');

        Blade::components($components->classes());
    }
}
