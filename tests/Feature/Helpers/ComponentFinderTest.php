<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\Helpers;

use Bjnstnkvc\Mjml\Helpers\ComponentFinder;
use Bjnstnkvc\Mjml\Tests\Fixtures\Modules\Mjml\View\Components\Mjml;
use Bjnstnkvc\Mjml\Tests\Fixtures\Modules\Panel\View\Components\MjList;
use Bjnstnkvc\Mjml\Tests\Fixtures\Modules\Panel\View\Components\Panel;
use Bjnstnkvc\Mjml\Tests\Fixtures\Modules\Panel\View\Components\PanelItem;
use Bjnstnkvc\Mjml\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class ComponentFinderTest extends TestCase
{
    #[Test]
    public function it_finds_the_classes_by_tag(): void
    {
        $this->assertSame([
            'mjml' => Mjml::class,
            'mj-list' => MjList::class,
            'mj-panel' => Panel::class,
            'mj-panel-item' => PanelItem::class,
        ], $this->finder()->classes());
    }

    #[Test]
    public function it_finds_the_view_folders(): void
    {
        $modules = dirname(__DIR__, 2).'/Fixtures/Modules';

        $this->assertSame([
            $modules.'/Mjml/resources/views',
            $modules.'/Panel/resources/views',
        ], $this->finder()->views());
    }

    #[Test]
    public function it_finds_nothing_in_a_missing_folder(): void
    {
        $finder = new ComponentFinder(__DIR__.'/missing', 'Missing');

        $this->assertSame([], $finder->classes());
        $this->assertSame([], $finder->views());
    }

    /**
     * Finder for the example components.
     */
    private function finder(): ComponentFinder
    {
        return new ComponentFinder(dirname(__DIR__, 2).'/Fixtures/Modules', 'Bjnstnkvc\\Mjml\\Tests\\Fixtures\\Modules');
    }
}
