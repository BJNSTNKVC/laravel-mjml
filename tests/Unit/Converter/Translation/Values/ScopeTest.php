<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Converter\Translation\Values;

use Bjnstnkvc\Mjml\Converter\Translation\Enums\Kind;
use Bjnstnkvc\Mjml\Converter\Translation\Enums\Reach;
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
    public function it_shares_assignments_with_a_loop(): void
    {
        $scope = Scope::email(assigned: ['total', 'this'])->loop('item', 'key', reach: Reach::Email);

        $this->assertSame('$total ?? null', $scope->find('total')?->php());
        $this->assertSame('$total', $scope->assign('total', Kind::Number)?->find('total')?->php());
        $this->assertNotInstanceOf(Reference::class, $scope->find('this'));
    }

    #[Test]
    public function it_forgets_the_kind_of_a_value_that_a_loop_can_change(): void
    {
        $scope = Scope::email()->assign('total', Kind::Number)?->loop('item', 'key', reach: Reach::Email);

        $total = $scope?->find('total');

        $this->assertInstanceOf(Reference::class, $total);
        $this->assertSame('$total', $total->php());
        $this->assertSame(Kind::Unknown, $total->kind);
    }

    #[Test]
    public function it_only_shares_the_names_from_before_with_a_loop(): void
    {
        $scope = Scope::email(assigned: ['total', 'last'])->assign('total', Kind::Number)?->loop('item', 'key', reach: Reach::Loop);

        $this->assertSame('$total', $scope?->named('total')?->php());
        $this->assertSame(Kind::Unknown, $scope->named('total')->kind);
        $this->assertNotInstanceOf(Reference::class, $scope->named('last'));
    }

    #[Test]
    public function it_gives_names_a_variable_of_their_own(): void
    {
        $scope = Scope::email(['total'])->rename(['total' => 'total2']);

        $this->assertSame('$total2', $scope->find('total')?->php());
        $this->assertSame('total3', $scope->pick('total'));
        $this->assertSame(['total'], $scope->beyond(Scope::email()));
        $this->assertSame([], $scope->beyond($scope));
    }

    #[Test]
    public function it_tells_which_names_keep_their_value_in_a_loop(): void
    {
        $email = Scope::email()->assign('sizes', Kind::List)?->assign('total', Kind::Number) ?? Scope::email();
        $loop = $email->loop('item', 'key', reach: Reach::Loop);
        $end = $loop->assign('total', Kind::Number) ?? $loop;

        $this->assertSame(['sizes', 'total'], $email->unchanged($loop, [$loop, $email]));
        $this->assertSame(['sizes'], $email->unchanged($loop, [$end, $email]));
    }

    #[Test]
    public function it_names_the_parameters_of_a_function(): void
    {
        $scope = Scope::email(['name'])->callback(['name', 'key']);

        $this->assertSame('$name2', $scope->find('name')?->php());
        $this->assertSame('$key', $scope->find('key')?->php());
        $this->assertSame('key2', $scope->pick('key'));
    }

    #[Test]
    public function it_restores_names_from_another_scope(): void
    {
        $email = Scope::email()->with(['item' => Reference::local('product')]);
        $loop = $email->with(['item' => Reference::local('item'), 'key' => Reference::local('id'), 'line' => Reference::local('line')]);
        $scope = $loop->restore(['item', 'key'], $email);

        $this->assertSame('$product', $scope->find('item')?->php());
        $this->assertSame('$key', $scope->find('key')?->php());
        $this->assertSame('$line', $scope->find('line')?->php());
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
