<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Mjml\Tests\Unit;

use Bjnstnkvc\Mjml\Components\Mjml\View\Components\Mjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class MjmlTest extends TestCase
{
    #[Test]
    public function it_has_the_defaults_of_mjml(): void
    {
        $mjml = Mjml::resolve([]);

        $this->assertSame([null, 'und', 'auto', null], [$mjml->owa, $mjml->lang, $mjml->dir, $mjml->theme]);
    }

    #[Test]
    public function it_accepts_a_version_for_older_outlook_inboxes(): void
    {
        $this->assertSame('desktop', Mjml::resolve(['owa' => 'desktop'])->owa);
    }

    #[Test]
    #[DataProvider('languages')]
    public function it_resolves_its_language(?string $lang, string $expected): void
    {
        $this->assertSame($expected, Mjml::resolve(['lang' => $lang])->lang);
    }

    #[Test]
    #[DataProvider('directions')]
    public function it_resolves_its_direction(?string $dir, string $expected): void
    {
        $this->assertSame($expected, Mjml::resolve(['dir' => $dir])->dir);
    }

    #[Test]
    public function it_accepts_a_theme(): void
    {
        $this->assertSame('winter', Mjml::resolve(['theme' => 'winter'])->theme);
    }

    /**
     * Languages given and the one used.
     *
     * @return array<string, array{string|null, string}>
     */
    public static function languages(): array
    {
        return [
            'none' => [null, 'und'],
            'empty' => ['', 'und'],
            'language' => ['es', 'es'],
            'language with a region' => ['pt-PT', 'pt-PT'],
        ];
    }

    /**
     * Directions given and the one used.
     *
     * @return array<string, array{string|null, string}>
     */
    public static function directions(): array
    {
        return [
            'none' => [null, 'auto'],
            'empty' => ['', 'auto'],
            'left to right' => ['ltr', 'ltr'],
            'right to left' => ['rtl', 'rtl'],
        ];
    }
}
