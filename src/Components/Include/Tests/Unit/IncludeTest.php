<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Include\Tests\Unit;

use Bjnstnkvc\Mjml\Components\Include\View\Components\MjInclude;
use Bjnstnkvc\Mjml\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class IncludeTest extends TestCase
{
    #[Test]
    public function it_has_the_attributes_of_mjml_and_data(): void
    {
        $include = MjInclude::resolve(['path' => 'styles.css', 'type' => 'css', 'css-inline' => 'inline', 'data' => ['name' => 'John']]);

        $this->assertSame('styles.css', $include->path);
        $this->assertSame('css', $include->type);
        $this->assertSame('inline', $include->cssInline);
        $this->assertSame(['name' => 'John'], $include->data);
    }

    #[Test]
    public function it_has_nothing_to_add_before_its_file_is_loaded(): void
    {
        $include = new MjInclude;

        $this->assertSame('', $include->head());
        $this->assertSame('', $include->styles());
        $this->assertSame([], $include->problems());
        $this->assertSame('', $include->toHtml());
    }
}
