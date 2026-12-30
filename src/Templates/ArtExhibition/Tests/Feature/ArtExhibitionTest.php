<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Templates\ArtExhibition\Tests\Feature;

use Bjnstnkvc\Mjml\Console\TemplateFinder;
use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class ArtExhibitionTest extends TestCase
{
    use ComparesWithMjml;

    #[Test]
    public function it_matches_the_official_output(): void
    {
        $template = (new TemplateFinder)->find('art-exhibition');
        $official = (string) file_get_contents(__DIR__.'/../Fixtures/art-exhibition.html');

        $this->assertSameMarkup(
            $this->withOwnIcons($official),
            $this->html($template->email('art-exhibition')),
        );
    }
}
