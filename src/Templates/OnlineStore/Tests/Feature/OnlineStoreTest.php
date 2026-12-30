<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Templates\OnlineStore\Tests\Feature;

use Bjnstnkvc\Mjml\Console\TemplateFinder;
use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class OnlineStoreTest extends TestCase
{
    use ComparesWithMjml;

    #[Test]
    public function it_matches_the_official_output(): void
    {
        $template = (new TemplateFinder)->find('online-store');
        $official = (string) file_get_contents(__DIR__.'/../Fixtures/online-store.html');

        $this->assertSameMarkup(
            $this->withOwnIcons($official),
            $this->html($template->email('online-store')),
        );
    }
}
