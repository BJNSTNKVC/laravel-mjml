<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Spacer\Tests\Unit;

use Bjnstnkvc\Mjml\Components\Spacer\View\Components\Spacer;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use ReflectionParameter;

class SpacerTest extends TestCase
{
    #[Test]
    public function it_has_the_defaults_of_mjml(): void
    {
        $this->assertSame(
            ['height' => '20px'],
            Arr::where($this->attributes(Spacer::resolve([])), fn (mixed $value): bool => is_string($value)),
        );
    }

    #[Test]
    #[DataProvider('values')]
    public function it_accepts_an_attribute(string $attribute, string $value, string $expected): void
    {
        $this->assertSame($expected, $this->attributes(Spacer::resolve([$attribute => $value]))[$attribute]);
    }

    /**
     * Attributes with a value, and the one used.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function values(): array
    {
        return [
            'container background color' => ['containerBackgroundColor', '#f4f4f4', '#f4f4f4'],
            'short container background color' => ['containerBackgroundColor', '#abc', '#aabbcc'],
            'CSS classes' => ['cssClass', 'gap wide', 'gap wide'],
            'height' => ['height', '50px', '50px'],
            'height in percent' => ['height', '10%', '10%'],
            'padding' => ['padding', '5px 10px', '5px 10px'],
            'bottom padding' => ['paddingBottom', '10px', '10px'],
            'left padding' => ['paddingLeft', '10px', '10px'],
            'right padding' => ['paddingRight', '10px', '10px'],
            'top padding' => ['paddingTop', '10px', '10px'],
        ];
    }

    /**
     * Attributes of a spacer, by parameter.
     *
     * @return array<string, mixed>
     */
    private function attributes(Spacer $spacer): array
    {
        return Collection::make((new ReflectionMethod($spacer, '__construct'))->getParameters())
            ->mapWithKeys(fn (ReflectionParameter $parameter): array => [$parameter->name => $spacer->{$parameter->name}])
            ->all();
    }
}
