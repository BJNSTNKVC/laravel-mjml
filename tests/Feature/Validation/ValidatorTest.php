<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\Validation;

use Bjnstnkvc\Mjml\Exceptions\InvalidMarkup;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Bjnstnkvc\Mjml\Validation\Problem;
use Closure;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Mail\Message;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Illuminate\View\ViewException;
use Orchestra\Testbench\Attributes\WithConfig;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

#[WithConfig('mail.default', 'array')]
#[WithConfig('mjml.validation', 'strict')]
class ValidatorTest extends TestCase
{
    /**
     * Folder of the fixtures.
     */
    private const string FIXTURES = __DIR__.'/../../Fixtures/Validation';

    /**
     * Find the views of the emails.
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        View::addLocation(self::FIXTURES.'/views');
        Blade::anonymousComponentPath(self::FIXTURES.'/views/components');
    }

    #[Test]
    public function it_accepts_valid_markup(): void
    {
        $this->assertStringContainsString('Hello John Doe,', $this->email('valid')->render());
    }

    #[Test]
    public function it_reports_what_mjml_reports(): void
    {
        $path = sys_get_temp_dir().'/mjml-'.bin2hex(random_bytes(8)).'.blade.php';

        copy(self::FIXTURES.'/email.invalid.mjml', $path);

        try {
            $problems = $this->problems(fn (): string => View::file($path)->render());
        } finally {
            unlink($path);
        }

        $official = file(self::FIXTURES.'/email.invalid.txt', FILE_IGNORE_NEW_LINES);

        $this->assertIsArray($official);
        $this->assertCount(10, $official);
        $this->assertEqualsCanonicalizing($official, Str::replace(" of {$path}", '', $problems));
    }

    #[Test]
    public function it_points_to_the_view_a_component_was_written_in(): void
    {
        $views = realpath(self::FIXTURES.'/views');

        $this->assertSame(
            [
                "Line 9 of {$views}/invalid.blade.php (mj-text) — Attribute colour is illegal",
                "Line 5 of {$views}/components/notice.blade.php (mj-text) — Attribute size is illegal",
            ],
            Str::replace(self::FIXTURES.'/views', (string) $views, $this->problems(fn (): string => $this->email('invalid')->render())),
        );
    }

    #[Test]
    public function it_names_only_the_tag_of_a_dynamic_component(): void
    {
        $this->assertSame(['mj-section — Attribute pading is illegal'], $this->problems(fn (): string => $this->email('dynamic')->render()));
    }

    /**
     * @param  list<string>  $problems
     */
    #[Test]
    #[DataProvider('emails')]
    public function it_reports_invalid_markup(string $email, array $problems): void
    {
        $this->assertSame($problems, $this->problems(fn (): string => $this->html($email)));
    }

    /**
     * @param  list<string>  $problems
     */
    #[Test]
    #[DataProvider('themes')]
    public function it_reports_mistakes_with_themes(string $email, array $problems): void
    {
        Config::set('mjml.themes.winter', ['attributes' => ['mj-text' => ['color' => 'var(--theme-ice)']]]);

        $this->assertSame($problems, $this->problems(fn (): string => $this->html($email)));
    }

    #[Test]
    public function it_logs_invalid_markup_and_renders_the_email(): void
    {
        Config::set('mjml.validation', 'soft');

        Log::shouldReceive('warning')
            ->once()
            ->with("The email has invalid markup:\nmj-body — Attribute colour is illegal\nmj-body — Element p doesn't exist or is not registered");

        $this->assertStringContainsString('</html>', $this->html('<x-mjml><x-mj-body colour="red"><p></p></x-mj-body></x-mjml>'));
    }

    #[Test]
    public function it_can_be_turned_off(): void
    {
        Config::set('mjml.validation', 'skip');

        Log::shouldReceive('warning')->never();

        $this->assertStringContainsString('</html>', $this->html('<x-mjml colour="red" />'));

        $this->send('unwrapped');
    }

    #[Test]
    public function it_stops_an_email_with_components_outside_mjml(): void
    {
        $this->expectException(InvalidMarkup::class);
        $this->expectExceptionMessageMatches('~Line 2 of \S+/unwrapped\.blade\.php \(mj-section\) — mj-section cannot be used without mjml around it$~D');

        $this->send('unwrapped');
    }

    #[Test]
    public function it_logs_components_outside_mjml_and_sends_the_email(): void
    {
        Config::set('mjml.validation', 'soft');

        Log::shouldReceive('warning')->once();

        $this->send('unwrapped');
    }

    #[Test]
    public function it_sends_valid_and_plain_emails(): void
    {
        Log::shouldReceive('warning')->never();

        $this->send('valid');

        Mail::raw('Hello John Doe,', fn (Message $message): Message => $message->to('john@example.com'));
    }

    /**
     * Emails and the problems in them.
     *
     * @return array<string, array{string, list<string>}>
     */
    public static function emails(): array
    {
        return [
            'no body' => [
                '<x-mjml><x-mj-head /></x-mjml>',
                ['mjml — mj-body is missing'],
            ],
            'unknown attribute of the email' => [
                '<x-mjml language="en"><x-mj-body /></x-mjml>',
                ['mjml — Attribute language is illegal'],
            ],
            'component outside the body' => [
                '<x-mjml><x-mj-body /><x-mj-section /></x-mjml>',
                ['mj-section — mj-section cannot be used inside mjml, only inside: mj-attributes, mj-body, mj-wrapper'],
            ],
            'component in a text' => [
                '<x-mjml><x-mj-body><x-mj-section><x-mj-column><x-mj-text><x-mj-image /></x-mj-text></x-mj-column></x-mj-section></x-mj-body></x-mjml>',
                ['mj-image — mj-image cannot be used inside mj-text, only inside: mj-attributes, mj-column, mj-hero'],
            ],
            'tags that are left out' => [
                '<x-mjml><x-mj-body><!-- <b> --><p>Lorem</p><custom-section></custom-section><p></p> 1 < 2</x-mj-body></x-mjml>',
                [
                    "mj-body — Element p doesn't exist or is not registered",
                    "mj-body — Element custom-section doesn't exist or is not registered",
                ],
            ],
            'tags in a text' => [
                '<x-mjml><x-mj-body><x-mj-section><x-mj-column><x-mj-text><b>Lorem</b></x-mj-text></x-mj-column></x-mj-section></x-mj-body></x-mjml>',
                [],
            ],
            'attributes every component has' => [
                '<x-mjml><x-mj-body><x-mj-section mj-class="wide" css-class="intro" cssClass="intro" /></x-mj-body></x-mjml>',
                [],
            ],
            'attribute without a value' => [
                '<x-mjml><x-mj-body :colour="null" /></x-mjml>',
                [],
            ],
            'attributes for every tag' => [
                '<x-mjml><x-mj-head><x-mj-attributes><x-mj-all font-family="Arial" /></x-mj-attributes></x-mj-head><x-mj-body /></x-mjml>',
                [],
            ],
        ];
    }

    /**
     * Emails with a theme and the problems in them.
     *
     * @return array<string, array{string, list<string>}>
     */
    public static function themes(): array
    {
        return [
            'values of the theme' => [
                '<x-mjml theme="default"><x-mj-body background-color="var(--theme-primary)" /></x-mjml>',
                [],
            ],
            'unknown theme' => [
                '<x-mjml theme="summer"><x-mj-body /></x-mjml>',
                ["mjml — Theme summer doesn't exist"],
            ],
            'unknown value in the theme' => [
                '<x-mjml theme="winter"><x-mj-body /></x-mjml>',
                ['mjml — Theme winter has no ice'],
            ],
            'unknown values in an attribute and a style' => [
                '<x-mjml><x-mj-head><x-mj-style>a { color: var(--theme-link); fill: var(--theme-link); margin: var(--theme-gap); }</x-mj-style></x-mj-head><x-mj-body background-color="var(--theme-page)" /></x-mjml>',
                ['mj-style — Theme default has no link, gap', 'mj-body — Theme default has no page'],
            ],
            'unknown value with another to fall back on' => [
                '<x-mjml><x-mj-body background-color="var(--theme-page, #ffffff)" /></x-mjml>',
                [],
            ],
        ];
    }

    /**
     * Problems found while rendering an email.
     *
     * @param  Closure(): string  $render
     * @return array<int, string>
     */
    private function problems(Closure $render): array
    {
        try {
            $render();
        } catch (ViewException $viewException) {
            $exception = $viewException->getPrevious();

            // Laravel wraps the exception once for every view that it passes through
            // on its way out, and an email can be made of any number of them. We
            // will unwrap it until we get to the one the package has thrown.
            while ($exception instanceof ViewException) {
                $exception = $exception->getPrevious();
            }

            $this->assertInstanceOf(InvalidMarkup::class, $exception);

            return Arr::map($exception->problems, fn (Problem $problem): string => $problem->toString());
        }

        return [];
    }

    /**
     * View of an email.
     */
    private function email(string $name): ViewContract
    {
        /** @var view-string $name */
        return View::make($name);
    }

    /**
     * Send the view of an email.
     */
    private function send(string $view): void
    {
        Mail::send($view, [], fn (Message $message): Message => $message->to('john@example.com')->subject('Welcome'));
    }
}
