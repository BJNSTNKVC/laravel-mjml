<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Templates\ProductCarousel\Tests\Feature;

use Bjnstnkvc\Mjml\Console\TemplateFinder;
use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class ProductCarouselTest extends TestCase
{
    use ComparesWithMjml;

    #[Test]
    public function it_matches_the_official_output(): void
    {
        $template = (new TemplateFinder)->find('product-carousel');
        $official = (string) file_get_contents(__DIR__.'/../Fixtures/product-carousel.html');

        $this->assertSameMarkup(
            $this->withOwnIcons($official),
            $this->html($template->email('product-carousel')),
        );
    }
}
