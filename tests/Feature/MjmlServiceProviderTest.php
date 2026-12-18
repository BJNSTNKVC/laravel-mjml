<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature;

use Bjnstnkvc\Mjml\MjmlServiceProvider;
use Bjnstnkvc\Mjml\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class MjmlServiceProviderTest extends TestCase
{
    #[Test]
    public function it_registers_the_service_provider(): void
    {
        $this->assertNotNull($this->app);
        $this->assertArrayHasKey(MjmlServiceProvider::class, $this->app->getLoadedProviders());
    }
}
