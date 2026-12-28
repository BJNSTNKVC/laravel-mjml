<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Templates\Referral\Tests\Feature;

use Bjnstnkvc\Mjml\Console\TemplateFinder;
use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class ReferralTest extends TestCase
{
    use ComparesWithMjml;

    #[Test]
    public function it_matches_the_official_output(): void
    {
        $template = (new TemplateFinder)->find('referral');

        $this->assertSameMarkup(
            (string) file_get_contents(__DIR__.'/../Fixtures/referral.html'),
            $this->html($template->email('referral')),
        );
    }
}
