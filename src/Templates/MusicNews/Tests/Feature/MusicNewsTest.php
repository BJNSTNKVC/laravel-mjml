<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Templates\MusicNews\Tests\Feature;

use Bjnstnkvc\Mjml\Console\TemplateFinder;
use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class MusicNewsTest extends TestCase
{
    use ComparesWithMjml;

    #[Test]
    public function it_matches_the_official_output(): void
    {
        $template = (new TemplateFinder)->find('music-news');
        $official = (string) file_get_contents(__DIR__.'/../Fixtures/music-news.html');

        $this->assertSameMarkup(
            $this->withOwnIcons($official),
            $this->html($template->email('music-news')),
        );
    }
}
