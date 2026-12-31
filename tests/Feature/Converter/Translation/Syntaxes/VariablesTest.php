<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\Converter\Translation\Syntaxes;

use Bjnstnkvc\Mjml\Converter\Translation\Syntaxes\Variables;
use Bjnstnkvc\Mjml\Converter\Writing\Writer;
use Bjnstnkvc\Mjml\Tests\Concerns\TranslatesMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Arr;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class VariablesTest extends TestCase
{
    use TranslatesMjml;

    #[Test]
    #[DataProvider('variables')]
    public function it_fills_in_variables(string $placeholder, string $blade, string $value): void
    {
        $data = ['name' => 'John & Jane', 'order' => ['number' => '42', 'line-items' => [['name' => 'Freddie']]]];
        $section = "<mj-section><mj-column><mj-image alt=\"a {$placeholder}.\" /><mj-text>b {$placeholder}.</mj-text></mj-column></mj-section>";

        $translation = $this->translate($section, new Variables);
        $email = $this->html(Writer::write($translation), $data);

        $this->assertStringContainsString("<mj-image alt=\"a {$blade}.\" /><mj-text>b {$blade}.</mj-text>", $this->line($translation));
        $this->assertStringContainsString('<img alt="a '.e($value).'."', $email);
        $this->assertStringContainsString("b {$value}.", html_entity_decode($email));
        $this->assertSame([], $translation->unsupported());
    }

    #[Test]
    public function it_fills_in_variables_after_characters_blade_reads_along(): void
    {
        $translation = $this->translate('<mj-text css-class="john@{{ a }} {{{ b }}">john@{{ a }} {{{ b }}</mj-text>', new Variables);

        $this->assertSame(
            "<mj-text css-class=\"john&#64;{{ \$a }} &#123;{{ \$b }}\">john{!! '@' !!}{{ \$a }} {!! '{' !!}{{ \$b }}</mj-text>",
            $this->line($translation),
        );
    }

    #[Test]
    #[DataProvider('expressions')]
    public function it_leaves_everything_else_as_text(string $expression): void
    {
        $translation = $this->translate("<mj-text>{$expression}</mj-text>", new Variables);

        $this->assertSame("<mj-text>@{$expression}</mj-text>", $this->line($translation));
        $this->assertSame([$expression], Arr::pluck($translation->unsupported(), 'text'));
        $this->assertSame([], $translation->variables);
    }

    /**
     * Placeholders, the echoes they become and what those print.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function variables(): array
    {
        return [
            'name' => ['{{ name }}', '{{ $name }}', 'John & Jane'],
            'name without spaces' => ['{{name}}', '{{ $name }}', 'John & Jane'],
            'name over several lines' => ["{{\n  name\n}}", '{{ $name }}', 'John & Jane'],
            'name of a variable' => ['{{ $name }}', '{{ $name }}', 'John & Jane'],
            'path' => ['{{ order.number }}', "{{ data_get(\$order, 'number') }}", '42'],
            'long path' => ['{{ order.line-items.0.name }}', "{{ data_get(\$order, 'line-items.0.name') }}", 'Freddie'],
            'html in three braces' => ['{{{ name }}}', '{!! $name !!}', 'John & Jane'],
            'html in marks' => ['{!! name !!}', '{!! $name !!}', 'John & Jane'],
        ];
    }

    /**
     * Expressions that are more than a variable.
     *
     * @return array<string, array{string}>
     */
    public static function expressions(): array
    {
        return [
            'filter' => ['{{ name | upper }}'],
            'condition' => ['{{#if vip}}'],
            'call' => ['{!! name() !!}'],
            'name laravel uses itself' => ['{{ message }}'],
            'words' => ['{{ first name }}'],
        ];
    }
}
