<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\Helpers;

use Bjnstnkvc\Mjml\Helpers\Directives;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class DirectivesTest extends TestCase
{
    #[Test]
    #[DataProvider('names')]
    public function it_matches_the_names_of_directives(string $name, bool $matches): void
    {
        Blade::directive('shout', fn (): string => 'HELLO');

        $this->assertSame($matches, Str::isMatch('~^'.Directives::pattern().'$~i', $name));
    }

    /**
     * Words, and whether they name a directive.
     *
     * @return array<string, array{string, bool}>
     */
    public static function names(): array
    {
        return [
            'directive of blade' => ['foreach', true],
            'end of one' => ['endforeach', true],
            'directive of the app' => ['shout', true],
            'rule of css' => ['media', false],
            'start of a directive' => ['fore', false],
            'word' => ['johndoe', false],
        ];
    }
}
