<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Converter\Enums;

use Bjnstnkvc\Mjml\Converter\Enums\IncludeType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class IncludeTypeTest extends TestCase
{
    #[Test]
    #[DataProvider('types')]
    public function it_knows_which_files_hold_components(IncludeType $type, bool $isMjml): void
    {
        $this->assertSame($isMjml, $type->isMjml());
        $this->assertSame(! $isMjml, $type->isCode());
    }

    /**
     * Types, and whether their files hold components.
     *
     * @return array<string, array{IncludeType, bool}>
     */
    public static function types(): array
    {
        return [
            'mjml' => [IncludeType::Mjml, true],
            'css' => [IncludeType::Css, false],
            'html' => [IncludeType::Html, false],
        ];
    }
}
