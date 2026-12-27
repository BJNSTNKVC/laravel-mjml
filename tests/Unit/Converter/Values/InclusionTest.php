<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Converter\Values;

use Bjnstnkvc\Mjml\Converter\Enums\IncludeType;
use Bjnstnkvc\Mjml\Converter\Values\Inclusion;
use Bjnstnkvc\Mjml\Exceptions\InvalidMjml;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class InclusionTest extends TestCase
{
    /**
     * @param  array<string, string>  $attributes
     */
    #[Test]
    #[DataProvider('attributes')]
    public function it_reads_the_attributes_of_an_include(array $attributes, IncludeType $type, bool $isInline): void
    {
        $inclusion = Inclusion::of(['path' => './footer.mjml', ...$attributes], 4);

        $this->assertSame('./footer.mjml', $inclusion->path);
        $this->assertSame($type, $inclusion->type);
        $this->assertSame($isInline, $inclusion->isInline);
        $this->assertSame(4, $inclusion->line);
    }

    #[Test]
    public function it_needs_a_path(): void
    {
        $this->expectException(InvalidMjml::class);
        $this->expectExceptionMessage('The <mj-include> on line 4 has no path.');

        Inclusion::of(['path' => ''], 4);
    }

    #[Test]
    public function it_finds_the_file_from_a_folder(): void
    {
        $this->assertSame('/emails/../total price.mjml', Inclusion::of(['path' => '../total%20price.mjml'])->in('/emails'));
    }

    /**
     * Attributes, the type they give and whether it is inline.
     *
     * @return array<string, array{array<string, string>, IncludeType, bool}>
     */
    public static function attributes(): array
    {
        return [
            'no type' => [[], IncludeType::Mjml, false],
            'unknown type' => [['type' => 'text'], IncludeType::Mjml, false],
            'css' => [['type' => 'css'], IncludeType::Css, false],
            'inline css' => [['type' => 'css', 'css-inline' => 'inline'], IncludeType::Css, true],
            'inline css that is off' => [['type' => 'css', 'css-inline' => 'false'], IncludeType::Css, false],
            'html' => [['type' => 'html'], IncludeType::Html, false],
        ];
    }
}
