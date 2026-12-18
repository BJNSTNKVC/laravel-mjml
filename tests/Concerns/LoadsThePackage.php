<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Concerns;

use Bjnstnkvc\Mjml\MjmlServiceProvider;
use Illuminate\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Override;

trait LoadsThePackage
{
    /**
     * Load the package's service provider.
     *
     * @param  Application  $app
     * @return list<class-string<ServiceProvider>>
     */
    #[Override]
    protected function getPackageProviders($app): array
    {
        return [MjmlServiceProvider::class];
    }
}
