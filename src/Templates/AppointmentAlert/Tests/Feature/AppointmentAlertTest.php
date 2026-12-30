<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Templates\AppointmentAlert\Tests\Feature;

use Bjnstnkvc\Mjml\Console\TemplateFinder;
use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class AppointmentAlertTest extends TestCase
{
    use ComparesWithMjml;

    #[Test]
    public function it_matches_the_official_output(): void
    {
        $template = (new TemplateFinder)->all()['appointment-alert'];

        $this->assertSameMarkup(
            (string) file_get_contents(__DIR__.'/../Fixtures/appointment-alert.html'),
            $this->html($template->email('appointment-alert')),
        );
    }
}
