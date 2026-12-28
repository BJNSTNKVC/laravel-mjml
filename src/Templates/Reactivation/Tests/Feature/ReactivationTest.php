<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Templates\Reactivation\Tests\Feature;

use Bjnstnkvc\Mjml\Console\TemplateFinder;
use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class ReactivationTest extends TestCase
{
    use ComparesWithMjml;

    #[Test]
    public function it_matches_the_official_output(): void
    {
        $template = (new TemplateFinder)->find('reactivation');

        $this->assertSameMarkup(
            (string) file_get_contents(__DIR__.'/../Fixtures/reactivation.html'),
            $this->html($template->email('reactivation')),
        );
    }
}
