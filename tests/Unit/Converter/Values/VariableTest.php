<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Converter\Values;

use Bjnstnkvc\Mjml\Converter\Values\Variable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class VariableTest extends TestCase
{
    #[Test]
    #[DataProvider('placeholders')]
    public function it_reads_the_variable_of_a_placeholder(string $placeholder, ?string $name, ?string $blade): void
    {
        $variable = Variable::parse($placeholder);

        $this->assertSame($name, $variable?->name);
        $this->assertSame($blade, $variable?->toBlade());
    }

    #[Test]
    public function it_names_the_variables_in_a_text(): void
    {
        $names = Variable::names('{{ order.number }}, {!! $name !!}, {{{ order.text }}}, {{ message }}, {{#if vip}}');

        $this->assertSame(['order', 'name'], $names);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    #[Test]
    #[DataProvider('values')]
    public function it_finds_its_value(string $placeholder, array $data, mixed $value): void
    {
        $this->assertSame($value, Variable::read($placeholder)->value($data));
    }

    /**
     * Placeholders, with their variable and the echo they become.
     *
     * @return array<string, array{string, string|null, string|null}>
     */
    public static function placeholders(): array
    {
        return [
            'name' => ['{{ first_name }}', 'first_name', '{{ $first_name }}'],
            'name with capitals' => ['{{FirstName}}', 'FirstName', '{{ $FirstName }}'],
            'name of a variable' => ['{{ $name }}', 'name', '{{ $name }}'],
            'name that starts as a reserved one' => ['{{ message_id }}', 'message_id', '{{ $message_id }}'],
            'reserved name with a capital' => ['{{ Message }}', 'Message', '{{ $Message }}'],
            'path' => ['{{ order.line-items.0 }}', 'order', "{{ data_get(\$order, 'line-items.0') }}"],
            'html' => ['{{{ order.text }}}', 'order', "{!! data_get(\$order, 'text') !!}"],
            'reserved name' => ['{{ message }}', null, null],
            'path in a reserved name' => ['{{ app.key }}', null, null],
            'globals of php' => ['{{ GLOBALS.name }}', null, null],
            'server of php' => ['{{ _SERVER.APP_KEY }}', null, null],
            'condition' => ['{{#if vip}}', null, null],
            'filter' => ['{{ name | upper }}', null, null],
            'function' => ['{{ phpinfo() }}', null, null],
            'property' => ['{{ $user->name }}', null, null],
            'name with a hyphen' => ['{{ first-name }}', null, null],
            'number' => ['{{ 1 }}', null, null],
            'braces that do not match' => ['{{ name !!}', null, null],
            'more than a placeholder' => ['{{ name }}!', null, null],
        ];
    }

    /**
     * Placeholders, with data and the value in it.
     *
     * @return array<string, array{string, array<string, mixed>, mixed}>
     */
    public static function values(): array
    {
        return [
            'name' => ['{{ name }}', ['name' => 'John'], 'John'],
            'name in another case' => ['{{ Name }}', ['name' => 'John'], null],
            'reserved name' => ['{{ message }}', ['message' => 'Hello'], 'Hello'],
            'path in an array' => ['{{ order.items.0 }}', ['order' => ['items' => ['Lorem']]], 'Lorem'],
            'path in an object' => ['{{{ order.number }}}', ['order' => (object) ['number' => 12]], 12],
            'path that leads nowhere' => ['{{ order.total }}', ['order' => ['number' => 12]], null],
            'no value' => ['{!! $name !!}', [], null],
        ];
    }
}
