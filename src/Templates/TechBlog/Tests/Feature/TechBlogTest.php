<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Templates\TechBlog\Tests\Feature;

use Bjnstnkvc\Mjml\Console\TemplateFinder;
use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class TechBlogTest extends TestCase
{
    use ComparesWithMjml;

    #[Test]
    public function it_matches_the_official_output(): void
    {
        $template = (new TemplateFinder)->find('tech-blog');
        $official = (string) file_get_contents(__DIR__.'/../Fixtures/tech-blog.html');

        $this->assertSameMarkup($official, $this->html($template->email('tech-blog')));
    }
}
