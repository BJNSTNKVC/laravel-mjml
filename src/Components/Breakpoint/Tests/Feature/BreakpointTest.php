<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Breakpoint\Tests\Feature;

use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\Concerns\RegistersStandIns;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class BreakpointTest extends TestCase
{
    use ComparesWithMjml;
    use RegistersStandIns;

    #[Test]
    public function it_sets_the_screen_width_from_which_columns_sit_side_by_side(): void
    {
        $html = $this->email('<x-mj-breakpoint width="320px" />');

        $this->assertStringContainsString('@media only screen and (min-width:320px) {', $html);
        $this->assertStringContainsString('<style media="screen and (min-width:320px)">', $html);
        $this->assertStringNotContainsString('480px', $html);
    }

    #[Test]
    public function it_sets_the_screen_width_below_which_styles_for_phones_apply(): void
    {
        $html = $this->email('<x-mj-breakpoint width="320px" />', '<x-mj-image /><x-mj-carousel />');

        $this->assertSame(2, substr_count($html, '@media only screen and (max-width:319px)'));
        $this->assertStringNotContainsString('479px', $html);
    }

    #[Test]
    #[DataProvider('unreadable')]
    public function it_keeps_the_default_without_a_width_in_pixels(string $width): void
    {
        $this->assertSame(
            $this->email('', '<x-mj-image />'),
            $this->email('<x-mj-breakpoint :width="$width" />', '<x-mj-image />', ['width' => $width]),
        );
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_uses_the_width_blade_rendered(string $head, string $expected): void
    {
        $this->assertStringContainsString("@media only screen and (min-width:{$expected})", $this->email($head));
    }

    #[Test]
    #[DataProvider('defaults')]
    public function it_starts_from_the_breakpoint_of_the_app(string|int|null $width, string $expected, string $lower): void
    {
        Config::set('mjml.breakpoint', $width);

        $html = $this->email('', '<x-mj-image />');

        $this->assertStringContainsString("@media only screen and (min-width:{$expected}) {", $html);
        $this->assertStringContainsString("<style media=\"screen and (min-width:{$expected})\">", $html);
        $this->assertStringContainsString("@media only screen and (max-width:{$lower})", $html);
    }

    #[Test]
    public function it_wins_over_the_breakpoint_of_the_app(): void
    {
        Config::set('mjml.breakpoint', '600px');

        $this->assertStringContainsString('(min-width:320px)', $this->email('<x-mj-breakpoint width="320px" />'));
    }

    #[Test]
    public function it_goes_back_to_the_breakpoint_of_the_app_without_a_width(): void
    {
        Config::set('mjml.breakpoint', '600px');

        $this->assertStringContainsString('(min-width:600px)', $this->email('<x-mj-breakpoint width="320px" /><x-mj-breakpoint />'));
    }

    #[Test]
    #[DataProvider('fixtures')]
    public function it_matches_the_official_output(string $fixture): void
    {
        $this->assertMatchesMjml(__DIR__."/../Fixtures/{$fixture}.mjml");
    }

    #[Test]
    public function it_only_counts_directly_in_the_first_head(): void
    {
        $breakpoint = '<x-mj-breakpoint width="320px" />';
        $section = '<x-mj-section><x-mj-column /><x-mj-column /></x-mj-section>';

        $this->assertStringNotContainsString(
            '320px',
            $this->html("<x-mjml>{$breakpoint}<x-mj-head><x-mj-attributes>{$breakpoint}</x-mj-attributes></x-mj-head><x-mj-head>{$breakpoint}</x-mj-head><x-mj-body>{$breakpoint}{$section}</x-mj-body></x-mjml>"),
        );
    }

    #[Test]
    public function it_leaves_out_attributes_mjml_does_not_have(): void
    {
        $this->assertSame(
            $this->email('<x-mj-breakpoint width="320px" />'),
            $this->email('<x-mj-breakpoint width="320px" class="custom" height="100px" />'),
        );
    }

    #[Test]
    public function it_is_allowed_in_the_head(): void
    {
        Config::set('mjml.validation', 'strict');

        $this->assertStringContainsString('(min-width:320px)', $this->email('<x-mj-breakpoint width="320px" />'));
    }

    /**
     * Widths that don't set a breakpoint.
     *
     * @return array<string, array{string}>
     */
    public static function unreadable(): array
    {
        return [
            'empty' => [''],
            'percent' => ['50%'],
            'another unit' => ['30em'],
            'no number' => ['wide'],
            'end of the style tag' => ['</style><script>'],
        ];
    }

    /**
     * Heads written with Blade and the width they set.
     *
     * @return array<string, array{string, string}>
     */
    public static function templates(): array
    {
        return [
            'behind a condition' => ['@if(false)<x-mj-breakpoint width="600px" />@else<x-mj-breakpoint width="320px" />@endif', '320px'],
            'after the one of a layout' => ['<x-mj-breakpoint width="600px" /><x-mj-breakpoint width="320px" />', '320px'],
            'number' => ['<x-mj-breakpoint :width="320" />', '320px'],
        ];
    }

    /**
     * Breakpoints of an app, with those of the email and its phone styles.
     *
     * @return array<string, array{string|int|null, string, string}>
     */
    public static function defaults(): array
    {
        return [
            'pixels' => ['600px', '600px', '599px'],
            'no unit' => ['600', '600px', '599px'],
            'number' => [600, '600px', '599px'],
            'none' => [null, '480px', '479px'],
            'empty' => ['', '480px', '479px'],
            'another unit' => ['30em', '480px', '479px'],
            'end of the style tag' => ['</style><script>', '480px', '479px'],
        ];
    }

    /**
     * Fixtures compared with the output of MJML.
     *
     * @return array<string, array{string}>
     */
    public static function fixtures(): array
    {
        return [
            'width' => ['width'],
            'no width' => ['missing'],
            'width with decimals' => ['decimals'],
            'more than one' => ['twice'],
            'more than one, the last without a width' => ['reset'],
            'text in it' => ['text'],
            'columns with a gutter' => ['gutter'],
            'version for older Outlook inboxes' => ['owa'],
            'no columns' => ['no-columns'],
        ];
    }

    /**
     * Render an email with the given head and contents of a column.
     *
     * @param  array<string, mixed>  $data
     */
    private function email(string $head, string $contents = '', array $data = []): string
    {
        return $this->html(<<<BLADE
            <x-mjml>
                <x-mj-head>{$head}</x-mj-head>
                <x-mj-body><x-mj-section><x-mj-column>{$contents}</x-mj-column><x-mj-column /></x-mj-section></x-mj-body>
            </x-mjml>
            BLADE, $data);
    }
}
