<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Browser\Integration;

use Bjnstnkvc\Mjml\Tests\Browser\TestCase;
use Bjnstnkvc\Mjml\Tests\Unit\Css\Selectors\MatcherTest;
use Illuminate\Support\Collection;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\Test;

class SelectorsTest extends TestCase
{
    /**
     * Script that finds the IDs for each selector.
     */
    private const string SCRIPT = <<<'JS'
        const find = (selector) => {
            try {
                return [...document.querySelectorAll(selector)].map((element) => element.id);
            } catch {
                return 'mistake';
            }
        };

        return arguments[0].map(find);
        JS;

    #[Override]
    protected function mail(): string
    {
        return (string) file_get_contents(__DIR__.'/../../Fixtures/selectors.html');
    }

    #[Test]
    public function it_matches_the_same_elements_as_a_browser(): void
    {
        $selectors = Collection::make(MatcherTest::selectors())
            ->mapWithKeys(fn (array $case): array => [$case[0] => $case[1]]);

        $this->assertSame($selectors->all(), $this->find($selectors->keys()));
    }

    #[Test]
    public function it_finds_mistakes_where_a_browser_does(): void
    {
        $selectors = Collection::make(MatcherTest::mistakes())
            ->mapWithKeys(fn (array $case): array => [$case[0] => 'mistake']);

        $this->assertSame($selectors->all(), $this->find($selectors->keys()));
    }

    /**
     * What the browser finds, by selector.
     *
     * @param  Collection<int, string>  $selectors
     * @return array<array-key, mixed>
     */
    private function find(Collection $selectors): array
    {
        $found = [];

        $this->browse(function (Browser $browser) use ($selectors, &$found): void {
            $found = $browser->visit('/')->driver->executeScript(self::SCRIPT, [$selectors->all()]);
        });

        return $selectors->combine((array) $found)->all();
    }
}
