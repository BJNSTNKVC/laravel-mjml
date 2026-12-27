<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Head\Tests\Unit;

use Bjnstnkvc\Mjml\Components\Head\View\Components\Head;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Bjnstnkvc\Mjml\View\Component;
use Bjnstnkvc\Mjml\View\Placeholders;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Str;
use Illuminate\View\ComponentSlot;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class HeadTest extends TestCase
{
    #[Test]
    public function it_has_no_attributes(): void
    {
        $head = Head::resolve(['class' => 'custom', 'title' => 'Hello John Doe'])->withAttributes([]);

        $this->assertInstanceOf(Head::class, $head);
        $this->assertSame([], $head->written());
    }

    /**
     * @param  int  $count  Number of components found.
     */
    #[Test]
    #[DataProvider('contents')]
    public function it_finds_the_components_inside(string $contents, int $count): void
    {
        $inner = Head::resolve([])->withName('mj-raw');

        $this->assertInstanceOf(Component::class, $inner);

        $head = Head::resolve([]);
        $head->resolveView()([
            'slot' => new ComponentSlot(Str::replace('{raw}', App::make(Placeholders::class)->hold($inner)->toHtml(), $contents)),
        ]);

        $this->assertSame(array_fill(0, $count, $inner), $head->contents());
    }

    /**
     * Contents of a head and the number of components in them.
     *
     * @return array<string, array{string, int}>
     */
    public static function contents(): array
    {
        return [
            'nothing' => ['', 0],
            'a component' => ['{raw}', 1],
            'components with text between them' => ['{raw} Lorem ipsum {raw}', 2],
            'a component in a tag' => ['<div>{raw}</div>', 1],
            'only text and tags' => ['<p>Lorem ipsum</p>', 0],
        ];
    }
}
