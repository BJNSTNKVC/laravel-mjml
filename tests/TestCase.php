<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests;

use Bjnstnkvc\Mjml\Tests\Concerns\LoadsThePackage;
use Orchestra\Testbench\TestCase as Testbench;

abstract class TestCase extends Testbench
{
    use LoadsThePackage;
}
