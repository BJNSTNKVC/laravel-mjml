<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Converter\Translation\Values;

use Bjnstnkvc\Mjml\Converter\Translation\Values\Reference;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Scope;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ScopeTest extends TestCase
{
    #[Test]
    public function it_finds_a_name_in_the_variables_of_an_email(): void
    {
        $scope = Scope::email();

        $this->assertSame('$name', $scope->find('name')?->php());
        $this->assertNotInstanceOf(Reference::class, $scope->find('this'));
        $this->assertNotInstanceOf(Reference::class, $scope->find('loop'));
        $this->assertNotInstanceOf(Reference::class, $scope->read(['name'], 1));
        $this->assertNotInstanceOf(Reference::class, $scope->read([]));
    }

    #[Test]
    public function it_finds_a_name_in_the_value_of_a_block(): void
    {
        $scope = Scope::email()->enter(Reference::variable('order'))->with(['line' => Reference::local('line')]);

        $this->assertSame("data_get(\$order, 'name')", $scope->find('name')?->php());
        $this->assertSame('$line', $scope->find('line')?->php());
        $this->assertSame('$name', $scope->read(['name'], 1)?->php());
        $this->assertSame("data_get(\$user, 'name')", $scope->shared(['user', 'name'])?->php());
    }

    #[Test]
    public function it_knows_nothing_about_an_unknown_block(): void
    {
        $scope = Scope::email()->loop('item', 'key')->with(['line' => Reference::local('line')])->unknown();

        $this->assertNotInstanceOf(Reference::class, $scope->find('name'));
        $this->assertNotInstanceOf(Reference::class, $scope->find('line'));
        $this->assertNotInstanceOf(Reference::class, $scope->key());
        $this->assertNotInstanceOf(Reference::class, $scope->progress('index'));
        $this->assertSame('$name', $scope->shared(['name'])?->php());
    }

    #[Test]
    public function it_follows_the_loops_around(): void
    {
        $scope = Scope::email()->loop('product', 'key')->loop('size', 'key2');

        $this->assertSame('$key2', $scope->key()?->php());
        $this->assertSame('$key', $scope->key(1)?->php());
        $this->assertNotInstanceOf(Reference::class, $scope->key(2));
        $this->assertSame('$loop->index', $scope->progress('index')?->php());
        $this->assertSame('$loop->parent->index', $scope->progress('index', 1)?->php());
        $this->assertNotInstanceOf(Reference::class, $scope->progress('index', 2));
    }

    #[Test]
    public function it_leaves_out_the_loops_around(): void
    {
        $scope = Scope::email()->loop('item', 'key')->with(['line' => Reference::local('item')])->withoutLoops();

        $this->assertNotInstanceOf(Reference::class, $scope->progress('index'));
        $this->assertSame('$item', $scope->find('line')?->php());
        $this->assertSame('item2', $scope->pick('item'));
    }

    #[Test]
    public function it_picks_variables_that_nothing_else_uses(): void
    {
        $scope = Scope::email(['product', 'product2'])->loop('size', 'key');

        $this->assertSame('name', $scope->pick('name'));
        $this->assertSame('product3', $scope->pick('product'));
        $this->assertSame('size2', $scope->pick('size'));
        $this->assertSame('item', $scope->pick('this'));
        $this->assertSame('item', $scope->pick('loop'));
        $this->assertSame('item', $scope->pick('line-item'));
    }
}
