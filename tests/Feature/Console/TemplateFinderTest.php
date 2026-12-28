<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\Console;

use Bjnstnkvc\Mjml\Console\TemplateFinder;
use Bjnstnkvc\Mjml\Console\Values\Template;
use Bjnstnkvc\Mjml\Exceptions\TemplateNotFound;
use Bjnstnkvc\Mjml\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class TemplateFinderTest extends TestCase
{
    #[Test]
    public function it_finds_the_templates_by_name(): void
    {
        $modules = dirname(__DIR__, 2).'/Fixtures/Templates';

        $this->assertEquals([
            'note' => new Template("{$modules}/Note/resources/views/note.blade.php"),
            'order-update' => new Template("{$modules}/OrderUpdate/resources/views/order-update.blade.php"),
        ], (new TemplateFinder($modules))->all());
    }

    #[Test]
    public function it_finds_nothing_in_a_missing_folder(): void
    {
        $this->assertSame([], (new TemplateFinder(__DIR__.'/missing'))->all());
    }

    #[Test]
    public function it_finds_one_template(): void
    {
        $modules = dirname(__DIR__, 2).'/Fixtures/Templates';

        $this->assertEquals(
            new Template("{$modules}/OrderUpdate/resources/views/order-update.blade.php"),
            (new TemplateFinder($modules))->find('order-update'),
        );
    }

    #[Test]
    public function it_reports_a_template_that_does_not_exist(): void
    {
        $this->expectException(TemplateNotFound::class);
        $this->expectExceptionMessage('There is no template named missing.');

        (new TemplateFinder(dirname(__DIR__, 2).'/Fixtures/Templates'))->find('missing');
    }
}
