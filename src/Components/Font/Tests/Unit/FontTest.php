<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Font\Tests\Unit;

use Bjnstnkvc\Mjml\Components\Font\View\Components\Font;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Str;
use Illuminate\View\ComponentSlot;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class FontTest extends TestCase
{
    #[Test]
    public function it_has_no_name_or_address_by_default(): void
    {
        $font = Font::resolve([]);

        $this->assertNull($font->name);
        $this->assertNull($font->href);
    }

    #[Test]
    public function it_accepts_a_name(): void
    {
        $this->assertSame('Raleway', Font::resolve(['name' => 'Raleway'])->name);
    }

    #[Test]
    public function it_accepts_an_address(): void
    {
        $this->assertSame('https://example.com/raleway.css', Font::resolve(['href' => 'https://example.com/raleway.css'])->href);
    }

    #[Test]
    #[DataProvider('addresses')]
    public function it_makes_its_address_safe_for_a_style_tag(?string $href, string $expected): void
    {
        $this->assertSame($expected, Font::resolve(['href' => $href])->url());
    }

    #[Test]
    public function it_renders_nothing_where_it_is_written(): void
    {
        $font = Font::resolve(['name' => 'Raleway', 'href' => 'https://example.com/raleway.css']);
        $font->resolveView()(['slot' => new ComponentSlot('Lorem ipsum')]);

        $this->assertSame('', Str::trim($font->toHtml()));
    }

    /**
     * Addresses as written and as printed in a style tag.
     *
     * @return array<string, array{string|null, string}>
     */
    public static function addresses(): array
    {
        return [
            'none' => [null, ''],
            'empty' => ['', ''],
            'only spaces' => ['  ', ''],
            'spaces around it' => [" https://example.com/raleway.css\n", 'https://example.com/raleway.css'],
            'query' => ['https://example.com/css2?family=Open+Sans:wght@400;700&display=swap', 'https://example.com/css2?family=Open+Sans:wght@400;700&display=swap'],
            'entity' => ['https://example.com/css?family=Lora&amp;display=swap', 'https://example.com/css?family=Lora&display=swap'],
            'space' => ['https://example.com/css?family=Open Sans', 'https://example.com/css?family=Open%20Sans'],
            'encoded already' => ['https://example.com/css?family=Open%20Sans', 'https://example.com/css?family=Open%20Sans'],
            'quotes, brackets and a backslash' => ['https://example.com/"\'()\\', 'https://example.com/%22%27%28%29%5C'],
            'end of the style tag' => ['https://example.com/</style><script>', 'https://example.com/%3C/style%3E%3Cscript%3E'],
        ];
    }
}
