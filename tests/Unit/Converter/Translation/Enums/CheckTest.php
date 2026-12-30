<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Converter\Translation\Enums;

use Bjnstnkvc\Mjml\Converter\Translation\Enums\Check;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Reference;
use Bjnstnkvc\Mjml\Helpers\Value;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class CheckTest extends TestCase
{
    #[Test]
    #[DataProvider('checks')]
    public function it_checks_a_value_in_php(Check $check, string $php, string $boolean): void
    {
        $this->assertTrue(method_exists(Value::class, $check->value));
        $this->assertSame($php, $check->php(Reference::variable('vip')));
        $this->assertSame($boolean, $check->php(Reference::loop('last', isBoolean: true)));
    }

    /**
     * Checks, with their PHP for a variable and for a boolean.
     *
     * @return array<string, array{Check, string, string}>
     */
    public static function checks(): array
    {
        return [
            'truthy' => [Check::Truthy, 'Value::isTruthy($vip ?? null)', '$loop->last'],
            'falsy' => [Check::Falsy, 'Value::isFalsy($vip ?? null)', '! $loop->last'],
            'present' => [Check::Present, 'Value::isPresent($vip ?? null)', '$loop->last'],
            'missing' => [Check::Missing, 'Value::isMissing($vip ?? null)', '! $loop->last'],
        ];
    }
}
