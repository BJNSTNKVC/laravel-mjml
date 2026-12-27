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
}
