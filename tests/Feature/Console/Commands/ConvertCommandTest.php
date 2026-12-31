<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\Console\Commands;

use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Finder\SplFileInfo;

class ConvertCommandTest extends TestCase
{
    /**
     * Email with nothing wrong in it.
     */
    private const string EMAIL = '<mjml><mj-body><mj-section><mj-column><mj-text>Hello John</mj-text></mj-column></mj-section></mj-body></mjml>';

    /**
     * Folder with the MJML files and the views.
     */
    private string $folder;

    /**
     * Create the folder and use the views in it.
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/mjml-'.bin2hex(random_bytes(8));

        File::makeDirectory("{$this->folder}/emails", recursive: true);
        Config::set('view.paths', ["{$this->folder}/views"]);
        View::addLocation("{$this->folder}/views");
    }

    /**
     * Remove the folder.
     */
    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    #[Test]
    public function it_converts_a_file_to_an_email_that_renders(): void
    {
        $source = $this->write('welcome.mjml', self::EMAIL);

        [$status, $output] = $this->convert(['path' => [$source]]);

        /** @var view-string $view */
        $view = 'mail.welcome';

        $this->assertSame(0, $status);
        $this->assertSame(['mail/welcome.blade.php'], $this->views());
        $this->assertStringContainsString("{$this->folder}/views/mail/welcome.blade.php", $output);
        $this->assertStringContainsString('Hello John</div>', View::make($view)->render());
    }

    #[Test]
    public function it_converts_a_folder_and_those_in_it(): void
    {
        $this->write('welcome.mjml', self::EMAIL);
        $this->write('orders/shipped.MJML', self::EMAIL);
        $this->write('orders/notes.txt', self::EMAIL);
        $this->write('node_modules/mjml/test.mjml', self::EMAIL);

        [$status] = $this->convert(['path' => ["{$this->folder}/emails/"]]);

        $this->assertSame(0, $status);
        $this->assertSame(['mail/orders/shipped.blade.php', 'mail/welcome.blade.php'], $this->views());
    }

    #[Test]
    public function it_converts_several_files(): void
    {
        $paths = [$this->write('welcome.mjml', self::EMAIL), $this->write('goodbye.mjml', self::EMAIL)];

        [$status] = $this->convert(['path' => $paths]);

        $this->assertSame(0, $status);
        $this->assertSame(['mail/goodbye.blade.php', 'mail/welcome.blade.php'], $this->views());
    }

    #[Test]
    public function it_gives_an_email_a_name_laravel_can_find(): void
    {
        $this->convert(['path' => [$this->write('welcome.v2.mjml', self::EMAIL)]]);

        $this->assertSame(['mail/welcome-v2.blade.php'], $this->views());
        $this->assertTrue(View::exists('mail.welcome-v2'));
    }

    #[Test]
    public function it_converts_nothing_when_a_path_has_no_mjml_files(): void
    {
        $email = $this->write('welcome.mjml', self::EMAIL);
        $paths = [$this->write('notes.txt', self::EMAIL), "{$this->folder}/missing.mjml", "{$this->folder}/empty"];

        File::makeDirectory("{$this->folder}/empty");

        foreach ($paths as $path) {
            [$status, $output] = $this->convert(['path' => [$email, $path]]);

            $this->assertSame(1, $status);
            $this->assertStringContainsString("There are no MJML files at {$path}.", $output);
        }

        $this->assertSame([], $this->views());
    }

    #[Test]
    public function it_writes_to_another_folder(): void
    {
        $source = $this->write('welcome.mjml', self::EMAIL);

        $this->convert(['path' => [$source], '--output' => "{$this->folder}/views/emails/"]);

        $this->assertSame(['emails/welcome.blade.php'], $this->views());
    }

    #[Test]
    public function it_only_overwrites_an_email_when_forced(): void
    {
        $source = $this->write('welcome.mjml', self::EMAIL);
        $view = "{$this->folder}/views/mail/welcome.blade.php";

        File::ensureDirectoryExists(dirname($view));
        File::put($view, 'Edited');

        [$status, $output] = $this->convert(['path' => [$source]]);

        $this->assertSame(0, $status);
        $this->assertStringContainsString('ALREADY EXISTS', $output);
        $this->assertStringContainsString('Use --force to overwrite them.', $output);
        $this->assertSame('Edited', File::get($view));

        [$status, $output] = $this->convert(['path' => [$source], '--force' => true]);

        $this->assertSame(0, $status);
        $this->assertStringNotContainsString('ALREADY EXISTS', $output);
        $this->assertStringStartsWith('<mjml>', File::get($view));
    }

    #[Test]
    public function it_overwrites_an_email_each_time_it_is_forced(): void
    {
        $source = $this->write('welcome.mjml', self::EMAIL);

        $this->convert(['path' => [$source], '--force' => true]);

        [$status] = $this->convert(['path' => [$source], '--force' => true]);

        $this->assertSame(0, $status);
    }

    #[Test]
    public function it_never_writes_two_files_to_the_same_email(): void
    {
        $paths = [
            $this->write('orders/shipped.mjml', Str::replace('John', 'Jane', self::EMAIL)),
            $this->write('returns/shipped.mjml', self::EMAIL),
        ];

        [$status, $output] = $this->convert(['path' => $paths, '--force' => true]);

        $this->assertSame(1, $status);
        $this->assertStringContainsString('Another file was already converted to', $output);
        $this->assertStringContainsString('Hello Jane', File::get("{$this->folder}/views/mail/shipped.blade.php"));
    }

    #[Test]
    public function it_goes_on_after_a_file_it_cannot_convert(): void
    {
        $this->write('goodbye.mjml', '<mjml></mjml><mj-section></mj-section>');
        $this->write('welcome.mjml', self::EMAIL);

        [$status, $output] = $this->convert(['path' => ["{$this->folder}/emails"]]);

        $this->assertSame(1, $status);
        $this->assertStringContainsString('FAILED', $output);
        $this->assertStringContainsString('The email is not in a single <mjml> tag', $output);
        $this->assertSame(['mail/welcome.blade.php'], $this->views());
    }

    #[Test]
    public function it_shows_the_mistakes_in_a_file(): void
    {
        $source = $this->write('welcome.mjml', "<mjml>\n<mj-body>\n</mj-wrapper></mj-body></mjml>");

        [$status, $output] = $this->convert(['path' => [$source]]);

        $this->assertSame(0, $status);
        $this->assertStringContainsString('Line 3 (mj-wrapper) — </mj-wrapper> closes nothing', $output);
    }

    #[Test]
    public function it_loads_the_files_an_email_includes(): void
    {
        $this->write('orders/shipped.mjml', '<mjml><mj-body><mj-include path="../partials/footer.mjml" /></mj-body></mjml>');
        $footer = $this->write('partials/footer.mjml', "<mj-section><mj-column><mj-text>\nHello John</mj-text></mj-column></mj-wrapper></mj-section>");

        [$status, $output] = $this->convert(['path' => ["{$this->folder}/emails"]]);

        /** @var view-string $view */
        $view = 'mail.orders.shipped';

        $this->assertSame(0, $status);
        $this->assertSame(['mail/orders/shipped.blade.php'], $this->views());
        $this->assertStringContainsString("{$this->folder}/emails/partials/footer.mjml", $output);
        $this->assertStringContainsString('INCLUDED', $output);
        $this->assertStringContainsString('</mj-wrapper> closes nothing', $output);
        $this->assertStringContainsString('Hello John</div>', View::make($view)->render());

        File::put($footer, '<mj-section><mj-column><mj-text>Hello Jane</mj-text></mj-column></mj-section>');

        $this->assertStringContainsString('Hello Jane</div>', View::make($view)->render());
    }

    #[Test]
    public function it_warns_about_expressions_that_stay_as_they_are(): void
    {
        $source = $this->write('welcome.mjml', '<mjml><mj-body><mj-include path="footer.mjml" /></mj-body></mjml>');
        $this->write('footer.mjml', "<mj-section>\n<mj-column><mj-text>{{#if vip}}</mj-text></mj-column></mj-section>");

        [$status, $output] = $this->convert(['path' => [$source]]);

        $this->assertSame(0, $status);
        $this->assertStringContainsString('Line 2 has {{#if vip}}, which emails show as it is.', Str::squish($output));
    }

    #[Test]
    public function it_fills_in_the_files_an_email_includes(): void
    {
        $source = $this->write('welcome.mjml', '<mjml><mj-body><mj-raw>{{ name }}</mj-raw><mj-include path="footer.mjml" /></mj-body></mjml>');
        $this->write('footer.mjml', '<mj-section><mj-column><mj-text>Sent to {{ email }}</mj-text></mj-column></mj-section>');

        [$status, $output] = $this->convert(['path' => [$source]]);

        /** @var view-string $view */
        $view = 'mail.welcome';

        $this->assertSame(0, $status);
        $this->assertStringContainsString('Needs $name and $email', $output);
        $this->assertStringContainsString('There is nothing to fix.', $output);
        $this->assertStringContainsString(
            'Sent to john@example.com</div>',
            View::make($view, ['name' => 'John', 'email' => 'john@example.com'])->render(),
        );
    }

    #[Test]
    public function it_converts_variables_and_tells_which_ones_an_email_needs(): void
    {
        $source = $this->write('welcome.mjml', '<mjml><mj-body><mj-raw>{{ first_name }}: {{ order.number }}</mj-raw></mj-body></mjml>');

        [$status, $output] = $this->convert(['path' => [$source]]);

        /** @var view-string $view */
        $view = 'mail.welcome';

        $this->assertSame(0, $status);
        $this->assertStringContainsString('Needs $first_name and $order', $output);
        $this->assertStringNotContainsString('not supported', $output);
        $this->assertStringContainsString('John: 42', View::make($view, ['first_name' => 'John', 'order' => ['number' => 42]])->render());
    }

    #[Test]
    public function it_tells_what_is_not_supported(): void
    {
        $source = $this->write('welcome.mjml', "<mjml>\n<mj-body><mj-raw>{{#if vip}}</mj-raw></mj-body></mjml>");

        [$status, $output] = $this->convert(['path' => [$source]]);

        /** @var view-string $view */
        $view = 'mail.welcome';

        $this->assertSame(0, $status);
        $this->assertStringContainsString('Line 2 has {{#if vip}}, which is not supported', $output);
        $this->assertStringContainsString('Only variables are converted.', $output);
        $this->assertStringNotContainsString('Needs', $output);
        $this->assertStringContainsString('{{#if vip}}', View::make($view)->render());
    }

    #[Test]
    public function it_converts_a_file_in_a_template_language(): void
    {
        $source = $this->write('welcome.mjml', '<mjml><mj-body><mj-raw>{{#each users}}{{name}}, {{/each}}</mj-raw></mj-body></mjml>');

        [$status, $output] = $this->convert(['path' => [$source], '--syntax' => 'handlebars']);

        /** @var view-string $view */
        $view = 'mail.welcome';

        $this->assertSame(0, $status);
        $this->assertStringContainsString('Needs $users', $output);
        $this->assertStringContainsString('There is nothing to fix.', $output);
        $this->assertStringContainsString('John, Jane,', View::make($view, ['users' => [['name' => 'John'], ['name' => 'Jane']]])->render());
    }

    #[Test]
    public function it_converts_a_file_written_with_jinja(): void
    {
        $source = $this->write('welcome.mjml', '<mjml><mj-body><mj-raw>{% for user in users if user.active %}{{ user.name|upper }}, {% endfor %}</mj-raw></mj-body></mjml>');

        [$status, $output] = $this->convert(['path' => [$source], '--syntax' => 'jinja']);

        /** @var view-string $view */
        $view = 'mail.welcome';

        $users = [['name' => 'John', 'active' => true], ['name' => 'Jane', 'active' => false]];

        $this->assertSame(0, $status);
        $this->assertStringContainsString('Needs $users', $output);
        $this->assertStringContainsString('There is nothing to fix.', $output);

        $email = View::make($view, ['users' => $users])->render();

        $this->assertStringContainsString('JOHN,', $email);
        $this->assertStringNotContainsString('JANE,', $email);
    }

    #[Test]
    public function it_converts_a_file_written_with_nunjucks(): void
    {
        $source = $this->write('welcome.mjml', '<mjml><mj-body><mj-raw>{% for user in users|selectattr("active") %}{{ user.name|upper }}, {% endfor %}</mj-raw></mj-body></mjml>');

        [$status, $output] = $this->convert(['path' => [$source], '--syntax' => 'nunjucks']);

        /** @var view-string $view */
        $view = 'mail.welcome';

        $users = [['name' => 'John', 'active' => true], ['name' => 'Jane', 'active' => false]];

        $this->assertSame(0, $status);
        $this->assertStringContainsString('Needs $users', $output);
        $this->assertStringContainsString('There is nothing to fix.', $output);

        $email = View::make($view, ['users' => $users])->render();

        $this->assertStringContainsString('JOHN,', $email);
        $this->assertStringNotContainsString('JANE,', $email);
    }

    #[Test]
    public function it_converts_a_file_written_with_twig(): void
    {
        $source = $this->write('welcome.mjml', '<mjml><mj-body><mj-raw>{% for user in users|filter(user => user.active) %}{{ user.name|upper }}, {% endfor %}</mj-raw></mj-body></mjml>');

        [$status, $output] = $this->convert(['path' => [$source], '--syntax' => 'twig']);

        /** @var view-string $view */
        $view = 'mail.welcome';

        $users = [['name' => 'John', 'active' => true], ['name' => 'Jane', 'active' => false]];

        $this->assertSame(0, $status);
        $this->assertStringContainsString('Needs $users', $output);
        $this->assertStringContainsString('There is nothing to fix.', $output);

        $email = View::make($view, ['users' => $users])->render();

        $this->assertStringContainsString('JOHN,', $email);
        $this->assertStringNotContainsString('JANE,', $email);
    }

    #[Test]
    public function it_tells_what_a_template_language_has_that_is_not_supported(): void
    {
        $source = $this->write('welcome.mjml', "<mjml>\n<mj-body><mj-raw>{{upper name}}</mj-raw></mj-body></mjml>");

        [$status, $output] = $this->convert(['path' => [$source], '--syntax' => 'handlebars']);

        $this->assertSame(0, $status);
        $this->assertStringContainsString('Line 2 has {{upper name}}, which is not supported', $output);
        $this->assertStringContainsString('Not everything in Handlebars is supported', Str::squish($output));
        $this->assertStringNotContainsString('Only variables are converted.', $output);
    }

    #[Test]
    public function it_tells_what_jinja_has_that_is_not_supported(): void
    {
        $source = $this->write('welcome.mjml', "<mjml>\n<mj-body><mj-raw>{{ name|shout }}</mj-raw></mj-body></mjml>");

        [$status, $output] = $this->convert(['path' => [$source], '--syntax' => 'jinja']);

        $this->assertSame(0, $status);
        $this->assertStringContainsString('Line 2 has {{ name|shout }}, which is not supported', $output);
        $this->assertStringContainsString('Not everything in Jinja is supported', Str::squish($output));
    }

    #[Test]
    public function it_tells_what_nunjucks_has_that_is_not_supported(): void
    {
        $source = $this->write('welcome.mjml', "<mjml>\n<mj-body><mj-raw>{{ name|shout }}</mj-raw></mj-body></mjml>");

        [$status, $output] = $this->convert(['path' => [$source], '--syntax' => 'nunjucks']);

        $this->assertSame(0, $status);
        $this->assertStringContainsString('Line 2 has {{ name|shout }}, which is not supported', $output);
        $this->assertStringContainsString('Not everything in Nunjucks is supported', Str::squish($output));
    }

    #[Test]
    public function it_tells_what_twig_has_that_is_not_supported(): void
    {
        $source = $this->write('welcome.mjml', "<mjml>\n<mj-body><mj-raw>{{ name|shout }}</mj-raw></mj-body></mjml>");

        [$status, $output] = $this->convert(['path' => [$source], '--syntax' => 'twig']);

        $this->assertSame(0, $status);
        $this->assertStringContainsString('Line 2 has {{ name|shout }}, which is not supported', $output);
        $this->assertStringContainsString('Not everything in Twig is supported', Str::squish($output));
    }

    #[Test]
    public function it_mentions_the_template_languages_it_can_convert(): void
    {
        $source = $this->write('welcome.mjml', '<mjml><mj-body><mj-raw>{{#if vip}}{{/if}}</mj-raw></mj-body></mjml>');

        [, $output] = $this->convert(['path' => [$source]]);

        $this->assertStringContainsString('Add --syntax=handlebars, --syntax=jinja, --syntax=nunjucks or --syntax=twig when the files are written in that language', Str::squish($output));
    }

    #[Test]
    public function it_converts_nothing_from_a_template_language_it_does_not_know(): void
    {
        $source = $this->write('welcome.mjml', self::EMAIL);

        [$status, $output] = $this->convert(['path' => [$source], '--syntax' => 'erb']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString('There is no syntax named "erb". Those there are: handlebars, jinja, nunjucks and twig.', Str::squish($output));
        $this->assertSame([], $this->views());
        $this->assertSame(1, $this->convert(['path' => [$source], '--syntax' => ''])[0]);
    }

    #[Test]
    public function it_names_the_components_the_app_does_not_have(): void
    {
        $chart = "<mjml>\n<mj-body><mj-chart type=\"bar\" /><mj-code /></mj-body></mjml>";

        $this->write('orders.mjml', $chart);
        $this->write('welcome.mjml', $chart);

        [$status, $output] = $this->convert(['path' => ["{$this->folder}/emails"]]);

        $this->assertSame(0, $status);
        $this->assertStringContainsString('Line 2 (mj-chart) — mj-chart is not part of MJML', $output);
        $this->assertStringContainsString('The app has no Blade component yet for mj-chart and mj-code.', Str::squish($output));
        $this->assertStringContainsString('<mj-chart type="bar" />', File::get("{$this->folder}/views/mail/welcome.blade.php"));
    }

    #[Test]
    public function it_tells_that_there_is_nothing_to_fix(): void
    {
        $source = $this->write('welcome.mjml', Str::replace('John', '{{ name }}', self::EMAIL));

        [, $output] = $this->convert(['path' => [$source]]);

        $this->assertStringContainsString('Converted 1 email. There is nothing to fix.', $output);

        [, $output] = $this->convert(['path' => [$source]]);

        $this->assertStringNotContainsString('Converted', $output);
    }

    #[Test]
    public function it_counts_the_files_with_something_to_fix(): void
    {
        $this->write('a.mjml', Str::replace('<mj-section>', '<mj-section colour="red">', self::EMAIL));
        $this->write('b.mjml', Str::replace('John', '{{#if vip}}', self::EMAIL));
        $this->write('c.mjml', Str::replace('</mj-body>', '<mj-include path="footer.mjml" /></mj-body>', self::EMAIL));
        $this->write('d.mjml', self::EMAIL);
        $this->write('footer.mjml', '<mj-text>John</mj-text>');
        $this->write('unfinished.mjml', '<mjml');

        [$status, $output] = $this->convert(['path' => ["{$this->folder}/emails"]]);

        $this->assertSame(1, $status);
        $this->assertStringContainsString('Converted 4 emails. Check what is listed below 4 files.', $output);
        $this->assertStringNotContainsString('nothing to fix', $output);
    }

    #[Test]
    public function it_fails_when_a_file_an_email_includes_is_missing(): void
    {
        $source = $this->write('welcome.mjml', '<mjml><mj-include path="footer.mjml" /></mjml>');

        [$status, $output] = $this->convert(['path' => [$source]]);

        $this->assertSame(1, $status);
        $this->assertStringContainsString('Line 1 includes footer.mjml, which does not exist', $output);
        $this->assertSame([], $this->views());
    }

    /**
     * Write an MJML file and return its path.
     */
    private function write(string $name, string $mjml): string
    {
        $path = "{$this->folder}/emails/{$name}";

        File::ensureDirectoryExists(dirname($path));
        File::put($path, $mjml);

        return $path;
    }

    /**
     * Run the command and return its status and output.
     *
     * @param  array<string, mixed>  $parameters
     * @return array{int, string}
     */
    private function convert(array $parameters): array
    {
        $status = Artisan::call('mjml:convert', $parameters);

        return [$status, Artisan::output()];
    }

    /**
     * Paths of all views within their folder.
     *
     * @return list<string>
     */
    private function views(): array
    {
        $folder = "{$this->folder}/views";
        $files = File::isDirectory($folder) ? File::allFiles($folder) : [];

        return array_values(Arr::sort(Arr::map($files, fn (SplFileInfo $file): string => $file->getRelativePathname())));
    }
}
