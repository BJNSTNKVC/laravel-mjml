<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests;

use Bjnstnkvc\Mjml\Tests\Concerns\LoadsThePackage;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Foundation\Application;
use Orchestra\Testbench\TestCase as Testbench;
use Override;

abstract class TestCase extends Testbench
{
    use LoadsThePackage;

    /**
     * Compile views again in every test.
     *
     * @param  Application  $app
     */
    #[Override]
    protected function defineEnvironment($app): void
    {
        // The example components share their tags with the real ones, so the same
        // markup can stand for either. A view that was compiled by one test may
        // then render the wrong components when the next test comes to use it.
        $app->make(Repository::class)->set('view.cache', false);
    }
}
