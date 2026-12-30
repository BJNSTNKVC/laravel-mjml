<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Converter\Translation\Enums;

use Bjnstnkvc\Mjml\Converter\Translation\Enums\Kind;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class KindTest extends TestCase
{
    /**
     * @param  list<Kind>  $kinds
     */
    #[Test]
    #[DataProvider('kinds')]
    public function it_finds_what_kinds_have_in_common(array $kinds, Kind $common): void
    {
        $this->assertSame($common, Kind::common(...$kinds));
    }

    #[Test]
    public function it_knows_which_values_can_be_printed_or_calculated_with(): void
    {
        $this->assertTrue(Kind::Boolean->isUnprintable());
        $this->assertTrue(Kind::List->isUnprintable());
        $this->assertFalse(Kind::Unknown->isUnprintable());
        $this->assertTrue(Kind::Unknown->isNumeric());
        $this->assertTrue(Kind::Number->isNumeric());
        $this->assertFalse(Kind::Text->isNumeric());
    }

    /**
     * Kinds, with the one for all of them.
     *
     * @return array<string, array{list<Kind>, Kind}>
     */
    public static function kinds(): array
    {
        return [
            'same' => [[Kind::Text, Kind::Text], Kind::Text],
            'different' => [[Kind::Text, Kind::Number], Kind::Unknown],
            'all true or false' => [[Kind::Boolean, Kind::Boolean], Kind::Boolean],
            'one true or false' => [[Kind::Unknown, Kind::Boolean], Kind::Unprintable],
            'one list' => [[Kind::List, Kind::Text], Kind::Unprintable],
        ];
    }
}
