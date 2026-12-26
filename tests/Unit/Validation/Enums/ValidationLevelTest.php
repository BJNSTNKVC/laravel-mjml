<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Validation\Enums;

use Bjnstnkvc\Mjml\Validation\Enums\ValidationLevel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ValidationLevelTest extends TestCase
{
    #[Test]
    #[DataProvider('levels')]
    public function it_tells_levels_apart(string $level, bool $isStrict, bool $isSoft, bool $isSkip): void
    {
        $validationLevel = ValidationLevel::from($level);

        $this->assertSame($isStrict, $validationLevel->isStrict());
        $this->assertSame($isSoft, $validationLevel->isSoft());
        $this->assertSame($isSkip, $validationLevel->isSkip());
    }

    /**
     * Levels as written in the configuration, with their checks.
     *
     * @return array<string, array{string, bool, bool, bool}>
     */
    public static function levels(): array
    {
        return [
            'strict' => ['strict', true, false, false],
            'soft' => ['soft', false, true, false],
            'skip' => ['skip', false, false, true],
        ];
    }
}
