<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\Integration;

use Bjnstnkvc\Mjml\Tests\TestCase;
use Bjnstnkvc\Mjml\Validation\Nesting;
use Bjnstnkvc\Mjml\View\ComponentFinder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use ReflectionParameter;

class AiGuidelinesTest extends TestCase
{
    /**
     * Attributes MJML uses without documenting them, by tag.
     */
    private const array UNDOCUMENTED = [
        'mj-accordion' => ['align'],
        'mj-accordion-text' => ['border'],
        'mj-accordion-title' => ['border', 'icon-*'],
        'mj-carousel-image' => ['tb-width'],
        'mj-column' => ['align'],
        'mj-group' => ['align'],
        'mj-hero' => ['align', 'width'],
        'mj-navbar' => ['container-background-color'],
        'mj-section' => ['align'],
        'mj-wrapper' => ['align'],
    ];

    #[Test]
    public function it_renders_the_guidelines_without_running_their_examples(): void
    {
        $rendered = $this->html(self::guidelines());

        $this->assertStringContainsString('<mjml lang="en">', $rendered);
        $this->assertStringContainsString('{{ $order->number }}', $rendered);
        $this->assertStringNotContainsString('@verbatim', $rendered);
    }

    #[Test]
    public function it_points_the_guidelines_at_the_skill(): void
    {
        $this->assertStringContainsString('`mjml-development` skill', self::guidelines());
    }

    #[Test]
    public function it_describes_the_skill_in_its_front_matter(): void
    {
        $this->assertMatchesRegularExpression('~\A---\nname: mjml-development\ndescription: [^\n:]+\n---\n~', self::skill());
    }

    /**
     * @param  class-string  $class
     */
    #[Test]
    #[DataProvider('components')]
    public function it_lists_the_attributes_of_a_component(string $tag, string $class): void
    {
        $this->assertStringContainsString("\n### `<{$tag}>`\n", self::skill());
        $this->assertSame($this->attributes($tag, $class), $this->listed($tag));
    }

    #[Test]
    #[DataProvider('containers')]
    public function it_tells_what_goes_in_a_component(string $tag, string $contents): void
    {
        $allowed = Collection::make((new ComponentFinder)->classes())
            ->keys()
            ->reject(fn (string $child): bool => $child === 'mj-raw' || Nesting::lacks($child))
            ->filter(fn (string $child): bool => Nesting::allows($tag, $child))
            ->sort()
            ->values()
            ->all();

        $this->assertSame($allowed, Str::matchAll('~`<([a-z-]+)>`~', $contents)->sort()->values()->all());
    }

    #[Test]
    public function it_lists_the_values_of_the_default_theme(): void
    {
        $values = Collection::make(Config::array('mjml.themes.default'))
            ->filter(fn (mixed $value): bool => is_string($value))
            ->all();

        preg_match_all('~^\| `([a-z]+)` *\|[^|]+\| `([^`]+)` *\|$~m', self::skill(), $rows);

        $this->assertSame($values, array_combine($rows[1], $rows[2]));
    }

    #[Test]
    public function it_names_every_option_of_the_configuration(): void
    {
        foreach (array_keys(Config::array('mjml')) as $option) {
            $this->assertStringContainsString("`{$option}`", self::skill());
        }
    }

    #[Test]
    public function it_names_every_command(): void
    {
        $commands = Collection::make(Artisan::all())
            ->keys()
            ->filter(fn (string $command): bool => Str::startsWith($command, 'mjml:'));

        $this->assertNotEmpty($commands);

        foreach ($commands as $command) {
            $this->assertStringContainsString("php artisan {$command}", self::skill());
        }
    }

    #[Test]
    #[DataProvider('emails')]
    public function it_shows_emails_without_mistakes(string $email): void
    {
        Config::set('mjml.validation', 'strict');

        $order = (object) [
            'number' => 42,
            'customer' => 'John Doe',
            'note' => 'Lorem ipsum',
            'products' => [(object) ['name' => 'Dolor sit amet', 'image' => 'https://example.com/product.png']],
        ];

        $html = $this->html($email, ['order' => $order, 'url' => 'https://example.com/orders/42']);

        $this->assertStringStartsWith('<!doctype html>', $html);
        $this->assertStringContainsString('Hello John Doe,', $html);
        $this->assertStringNotContainsString('var(--theme-', $html);
    }

    /**
     * Component classes by tag.
     *
     * @return array<string, array{string, string}>
     */
    public static function components(): array
    {
        return Collection::make((new ComponentFinder)->classes())
            ->map(fn (string $class, string $tag): array => [$tag, $class])
            ->all();
    }

    /**
     * Components the skill lists the contents of.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function containers(): iterable
    {
        preg_match_all('~^- `<([a-z-]+)>` holds (.+?)\.$~ms', self::skill(), $lines, PREG_SET_ORDER);

        foreach ($lines as [, $tag, $contents]) {
            yield $tag => [$tag, $contents];
        }
    }

    /**
     * Whole emails among the examples.
     *
     * @return iterable<string, array{string}>
     */
    public static function emails(): iterable
    {
        foreach (['guidelines' => self::guidelines(), 'skill' => self::skill()] as $name => $contents) {
            preg_match('~^```blade\n([^`]*<mjml lang="en">.*?)^```$~ms', $contents, $example);

            yield $name => [$example[1] ?? ''];
        }
    }

    /**
     * Attributes of a component, as the skill writes them.
     *
     * @param  class-string  $class
     * @return array<int, string>
     */
    private function attributes(string $tag, string $class): array
    {
        if (! method_exists($class, '__construct')) {
            return [];
        }

        return Collection::make((new ReflectionMethod($class, '__construct'))->getParameters())
            ->reject(fn (ReflectionParameter $parameter): bool => $this->isLeftOut($tag, $parameter))
            ->map(fn (ReflectionParameter $parameter): string => $this->write($parameter))
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    /**
     * Whether the skill has a reason not to list an attribute.
     */
    private function isLeftOut(string $tag, ReflectionParameter $parameter): bool
    {
        $name = Str::kebab($parameter->getName());

        return $name === 'css-class' || Str::is(self::UNDOCUMENTED[$tag] ?? [], $name);
    }

    /**
     * Write an attribute with its default.
     */
    private function write(ReflectionParameter $parameter): string
    {
        $name = Str::of($parameter->getName())
            ->kebab()
            ->replaceMatches('~(?<=padding|border)-(top|right|bottom|left)$~', '-*')
            ->toString();

        $default = $parameter->getDefaultValue();

        return is_string($default) ? "{$name}=\"{$default}\"" : $name;
    }

    /**
     * Attributes the skill lists for a component.
     *
     * @return array<int, string>
     */
    private function listed(string $tag): array
    {
        $attributes = Str::of(self::skill())
            ->after("\n### `<{$tag}>`\n")
            ->before("\n#")
            ->match('~^Attributes: (.+?`)\.$~ms')
            ->toString();

        /** @var Collection<int, string> $names */
        $names = Str::matchAll('~`([^`]+)`~', $attributes);

        return $names->sort()->values()->all();
    }

    /**
     * Guidelines Laravel Boost loads.
     */
    private static function guidelines(): string
    {
        return (string) file_get_contents(__DIR__.'/../../../resources/boost/guidelines/core.blade.php');
    }

    /**
     * Skill Laravel Boost installs.
     */
    private static function skill(): string
    {
        return (string) file_get_contents(__DIR__.'/../../../resources/boost/skills/mjml-development/SKILL.md');
    }
}
