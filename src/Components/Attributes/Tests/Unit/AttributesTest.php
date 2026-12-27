<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Attributes\Tests\Unit;

use Bjnstnkvc\Mjml\Components\Attributes\View\Components\All;
use Bjnstnkvc\Mjml\Components\Attributes\View\Components\Attributes;
use Bjnstnkvc\Mjml\Components\Attributes\View\Components\MjClass;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Bjnstnkvc\Mjml\View\Component;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Str;
use Illuminate\View\ComponentSlot;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class AttributesTest extends TestCase
{
    #[Test]
    public function it_has_a_tag_for_each_kind_of_defaults(): void
    {
        $tags = Blade::getClassComponentAliases();

        $this->assertSame(Attributes::class, $tags['mj-attributes']);
        $this->assertSame(All::class, $tags['mj-all']);
        $this->assertSame(MjClass::class, $tags['mj-class']);
    }

    #[Test]
    public function it_has_classes_without_a_name_by_default(): void
    {
        $this->assertNull(MjClass::resolve([])->name);
    }

    #[Test]
    public function it_accepts_a_name_for_a_class(): void
    {
        $this->assertSame('quiet', MjClass::resolve(['name' => 'quiet'])->name);
    }

    /**
     * @param  class-string<Component>  $class
     */
    #[Test]
    #[DataProvider('components')]
    public function it_keeps_every_attribute_written_on_it(string $class): void
    {
        $component = $class::resolve([]);
        $component->withAttributes(['font-size' => '16px', 'color' => '#abc', 'padding' => null]);

        $this->assertSame(['fontSize' => '16px', 'color' => '#aabbcc'], $component->written());
    }

    /**
     * @param  class-string<Component>  $class
     */
    #[Test]
    #[DataProvider('components')]
    public function it_renders_nothing_where_it_is_written(string $class): void
    {
        $component = $class::resolve([]);
        $component->resolveView()(['slot' => new ComponentSlot('Lorem ipsum')]);

        $this->assertSame('', Str::trim($component->toHtml()));
    }

    /**
     * Components that hold defaults.
     *
     * @return array<string, array{class-string<Component>}>
     */
    public static function components(): array
    {
        return [
            'attributes' => [Attributes::class],
            'all' => [All::class],
            'class' => [MjClass::class],
        ];
    }
}
