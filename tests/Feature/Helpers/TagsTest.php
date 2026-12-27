<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\Helpers;

use Bjnstnkvc\Mjml\Helpers\Tags;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class TagsTest extends TestCase
{
    #[Test]
    #[DataProvider('tags')]
    public function it_adds_the_prefix(string $blade, string $expected): void
    {
        $this->assertSame($expected, Tags::prefix($blade));
    }

    #[Test]
    #[DataProvider('others')]
    public function it_leaves_everything_else_alone(string $blade): void
    {
        $this->assertSame($blade, Tags::prefix($blade));
    }

    #[Test]
    public function it_can_be_turned_off(): void
    {
        Config::set('mjml.tags', false);

        $this->assertSame('<mjml><mj-body /></mjml>', Tags::prefix('<mjml><mj-body /></mjml>'));
        $this->assertSame('<mjml lang="en"></mjml>', $this->html('<mjml lang="{{ $lang }}"></mjml>', ['lang' => 'en']));
        $this->assertStringContainsString('</html>', $this->html('<x-mjml><x-mj-body /></x-mjml>'));
    }

    #[Test]
    public function it_knows_whether_it_is_turned_off(): void
    {
        $this->assertFalse(Tags::disabled());

        Config::set('mjml.tags', false);

        $this->assertTrue(Tags::disabled());
    }

    /**
     * Tags before and after.
     *
     * @return array<string, array{string, string}>
     */
    public static function tags(): array
    {
        return [
            'email' => ['<mjml></mjml>', '<x-mjml></x-mjml>'],
            'email with attributes' => ['<mjml lang="en">', '<x-mjml lang="en">'],
            'component' => ['<mj-text>Lorem</mj-text>', '<x-mj-text>Lorem</x-mj-text>'],
            'component with several words' => ['<mj-social-element>', '<x-mj-social-element>'],
            'component that closes itself' => ['<mj-spacer/><mj-divider />', '<x-mj-spacer/><x-mj-divider />'],
            'attributes on lines of their own' => ["<mj-text\n    color=\"red\"\n>", "<x-mj-text\n    color=\"red\"\n>"],
            'attribute with an echo' => ['<mj-text color="{{ $color }}">', '<x-mj-text color="{{ $color }}">'],
            'both kinds of tags' => ['<x-mjml><mj-body /></x-mjml>', '<x-mjml><x-mj-body /></x-mjml>'],
            'after a part that is skipped' => ['{{-- <mj-text> --}}<mj-text>', '{{-- <mj-text> --}}<x-mj-text>'],
            'after a directive that is escaped' => ['@@verbatim <mj-text> @@endverbatim', '@@verbatim <x-mj-text> @@endverbatim'],
        ];
    }

    /**
     * Markup without any tags to change.
     *
     * @return array<string, array{string}>
     */
    public static function others(): array
    {
        return [
            'prefixed tags' => ['<x-mjml><x-mj-body /><x:mj-text></x:mj-text></x-mjml>'],
            'names that only look alike' => ['<mj><mjmlx><mjml-text><my-mj-text>mj-text'],
            'placeholders' => ['<mj-placeholder id="1a2b"></mj-placeholder>'],
            'Blade comment' => ["{{-- <mjml>\n<mj-text> --}}"],
            'verbatim block' => ["@verbatim\n<mj-text></mj-text>\n@endverbatim"],
            'PHP block' => ["@php \$tag = '<mj-text>'; @endphp"],
            'PHP tags' => ["<?php echo '<mjml>'; ?><?= '<mj-text>' ?>"],
            'PHP without an end' => ["<?php echo '<mjml>';"],
            'echo' => ["{{ '<mj-text>' }}"],
            'echo without escaping' => ["{!! '<mj-text>' !!}"],
        ];
    }
}
