<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Converter\Translation\Values;

use Bjnstnkvc\Mjml\Converter\Translation\Enums\Kind;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Formula;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Reference;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ReferenceTest extends TestCase
{
    /**
     * @param  list<string>  $variables
     */
    #[Test]
    #[DataProvider('references')]
    public function it_writes_a_value_in_php(Reference $reference, string $php, string $optional, string $items, array $variables): void
    {
        $this->assertSame($php, $reference->php());
        $this->assertSame($optional, $reference->optional());
        $this->assertSame($items, $reference->items());
        $this->assertSame($variables, $reference->variables);
    }

    #[Test]
    public function it_names_a_value(): void
    {
        $order = Reference::variable('order');

        $this->assertSame('order', $order->name());
        $this->assertSame('products', $order->get('products')->name());
        $this->assertNull($order->length()->name());
    }

    #[Test]
    public function it_copies_a_value_that_can_be_of_any_kind(): void
    {
        $order = Reference::local('order', Kind::Text);

        $this->assertSame(Kind::Unknown, $order->untyped()->kind);
        $this->assertSame('$order', $order->untyped()->php());
        $this->assertSame('order', $order->untyped()->name());
    }

    #[Test]
    #[DataProvider('keys')]
    public function it_only_accepts_keys_that_are_safe_in_a_view(string $key, bool $isAccepted): void
    {
        $this->assertSame($isAccepted, Reference::accepts($key));
    }

    /**
     * References, with their PHP and the variables in it.
     *
     * @return array<string, array{Reference, string, string, string, list<string>}>
     */
    public static function references(): array
    {
        $order = Reference::variable('order');
        $item = Reference::local('item');

        return [
            'variable' => [$order, '$order', '$order ?? null', '$order ?? []', ['order']],
            'path' => [
                $order->get('address')->get('city'),
                "data_get(\$order, 'address.city')",
                "data_get(\$order ?? null, 'address.city')",
                "data_get(\$order ?? null, 'address.city') ?? []",
                ['order'],
            ],
            'item' => [$item, '$item', '$item', '$item ?? []', []],
            'loop' => [Reference::loop('index'), '$loop->index', '$loop->index', '$loop->index ?? []', []],
            'length' => [
                $order->get('products')->length(),
                "Value::length(data_get(\$order, 'products'))",
                "Value::length(data_get(\$order ?? null, 'products'))",
                "Value::length(data_get(\$order ?? null, 'products')) ?? []",
                ['order'],
            ],
            'lookup' => [
                $order->lookup($item->get('id')),
                "data_get(\$order ?? null, [data_get(\$item, 'id')])",
                "data_get(\$order ?? null, [data_get(\$item, 'id')])",
                "data_get(\$order ?? null, [data_get(\$item, 'id')]) ?? []",
                ['order'],
            ],
            'path from itself' => [Reference::to($order), '$order', '$order ?? null', '$order ?? []', ['order']],
            'path from a formula' => [
                Reference::to(Formula::list($order))->get('0'),
                "data_get([\$order], '0')",
                "data_get([\$order ?? null], '0')",
                "data_get([\$order ?? null], '0') ?? []",
                ['order'],
            ],
            'lookup by a variable' => [
                $order->lookup(Reference::variable('key')),
                'data_get($order ?? null, [$key ?? null])',
                'data_get($order ?? null, [$key ?? null])',
                'data_get($order ?? null, [$key ?? null]) ?? []',
                ['order', 'key'],
            ],
        ];
    }

    /**
     * Keys, with whether a view can have them.
     *
     * @return array<string, array{string, bool}>
     */
    public static function keys(): array
    {
        return [
            'name' => ['first_name', true],
            'hyphen' => ['line-items', true],
            'number' => ['0', true],
            'accent' => ['prénom', true],
            'space' => ['first name', true],
            'quote' => ["a'b", false],
            'dot' => ['a.b', false],
            'every item' => ['*', false],
            'braces' => ['{{', false],
            'line break' => ["a\n", false],
            'nothing' => ['', false],
        ];
    }
}
