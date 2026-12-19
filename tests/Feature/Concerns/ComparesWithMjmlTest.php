<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\Concerns;

use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use Override;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\ExpectationFailedException;

class ComparesWithMjmlTest extends TestCase
{
    use ComparesWithMjml;

    /**
     * Stand in for the components the package doesn't have yet.
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Blade::anonymousComponentPath(__DIR__.'/../../Fixtures/components');
    }

    #[Test]
    public function it_matches_the_official_output(): void
    {
        $this->assertMatchesMjml(__DIR__.'/../../Fixtures/empty.mjml');
    }

    #[Test]
    public function it_fails_without_the_official_output(): void
    {
        $this->expectException(ExpectationFailedException::class);
        $this->expectExceptionMessage('npm run fixtures');

        $this->assertMatchesMjml(__DIR__.'/../../Fixtures/missing.mjml');
    }

    #[Test]
    public function it_fails_when_the_markup_differs(): void
    {
        $this->expectException(ExpectationFailedException::class);

        $this->assertSameMarkup('<td style="padding:10px">', '<td style="padding:20px">');
    }
}
