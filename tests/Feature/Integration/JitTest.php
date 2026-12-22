<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\Integration;

use Bjnstnkvc\Mjml\Tests\TestCase;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Process\Process;

class JitTest extends TestCase
{
    #[Test]
    #[RequiresPhpExtension('Zend OPcache')]
    public function it_renders_with_the_function_jit_of_php_8_3(): void
    {
        $process = new Process([
            PHP_BINARY,
            '-d', 'opcache.enable_cli=1',
            '-d', 'opcache.jit=1235',
            '-d', 'opcache.jit_buffer_size=64M',
            '-d', 'opcache.file_update_protection=0',
            '-d', 'pcov.enabled=0',
            __DIR__.'/../../Fixtures/Jit/render.php',
        ]);

        $process->run();

        $this->assertSame('300', $process->getOutput(), $process->getErrorOutput());
    }
}
