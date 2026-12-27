<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\Converter;

use Bjnstnkvc\Mjml\Converter\Converter;
use Bjnstnkvc\Mjml\Converter\Values\Conversion;
use Bjnstnkvc\Mjml\Converter\Values\Expression;
use Bjnstnkvc\Mjml\Converter\Values\Source;
use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Bjnstnkvc\Mjml\Validation\Problem;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class ConverterTest extends TestCase
{
    use ComparesWithMjml;

    /**
     * Folder with emails and the files they include.
     */
    private const string FIXTURES = __DIR__.'/../../../src/Components/Include/Tests/Fixtures';

    /**
     * Folder with the files to convert and the views.
     */
    private string $folder;

    /**
     * Create the folder.
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/mjml-'.bin2hex(random_bytes(8));

        File::makeDirectory("{$this->folder}/views/mail", recursive: true);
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
    #[DataProvider('emails')]
    public function it_converts_an_email_with_includes_that_renders_as_mjml_does(string $email, string $folder): void
    {
        $source = Source::in(self::FIXTURES.$folder, self::FIXTURES."/emails/{$email}.mjml");
        $views = "{$this->folder}/views/mail";
        $view = "{$views}/{$source->name()}.blade.php";

        File::ensureDirectoryExists(dirname($view));
        File::put($view, (string) Converter::convert(new Filesystem, [$source], $views)[0]->blade);

        $this->assertSameMarkup(File::get(self::FIXTURES."/emails/{$email}.html"), View::file($view)->render());
    }

    /**
     * @param  array<string, string>  $files
     */
    #[Test]
    #[DataProvider('includes')]
    public function it_leads_an_include_to_its_file(array $files, string $include): void
    {
        $email = Arr::first($this->convert($files))->blade ?? '';

        $this->assertStringContainsString("    {$include}\n", $email);
    }

    #[Test]
    public function it_leaves_an_include_in_the_text_of_a_component_alone(): void
    {
        [$conversion] = $this->convert(['email.mjml' => '<mjml><mj-text><mj-include path="a.mjml" /></mj-text></mjml>']);

        $this->assertStringContainsString('<mj-include path="a.mjml" />', $conversion->blade ?? '');
    }

    #[Test]
    public function it_only_converts_emails(): void
    {
        $conversions = $this->convert([
            'email.mjml' => '<mjml><mj-body><mj-include path="footer.mjml" /></mj-body></mjml>',
            'footer.mjml' => '<mjml><mj-body><mj-include path="logo.html" type="html" /></mj-body></mjml>',
            'header.mjml' => '<mj-section></mj-section>',
            'logo.html' => 'John',
        ]);

        $converted = Collection::make($conversions)
            ->mapWithKeys(fn (Conversion $conversion): array => [$conversion->source->name() => $conversion->blade !== null])
            ->all();

        $this->assertSame(['email' => true, 'footer' => false, 'header' => false, 'logo-html' => false], $converted);
    }

    #[Test]
    public function it_converts_a_file_that_others_include_on_its_own(): void
    {
        $conversions = $this->convert([
            'footer.mjml' => '<mjml><mj-body></mj-body></mjml>',
            'email.txt' => '<mjml><mj-include path="footer.mjml" /></mjml>',
        ]);

        $this->assertStringStartsWith('<mjml>', $conversions[0]->blade ?? '');
    }

    #[Test]
    public function it_keeps_the_mistakes_with_the_file_they_are_in(): void
    {
        $conversions = $this->convert([
            'email.mjml' => '<mjml><mj-body><mj-include path="footer.mjml" /></mj-body></mjml>',
            'footer.mjml' => "<mj-section>\n</mj-wrapper></mj-section>",
        ]);

        $this->assertCount(0, $conversions[0]->problems);
        $this->assertCount(1, $conversions[1]->problems);
    }

    #[Test]
    public function it_lists_all_mistakes_in_the_order_they_are_in_the_file(): void
    {
        [$conversion] = $this->convert([
            'email.mjml' => "<mjml>\n<mj-body colour=\"red\">\n</mj-wrapper>\n<mj-chart />\n<mj-chart /></mj-body></mjml>",
        ]);

        $this->assertSame(['Line 2', 'Line 3', 'Line 4', 'Line 5'], Arr::pluck($conversion->problems, 'location'));
        $this->assertSame(['mj-chart'], $conversion->missing);
        $this->assertTrue($conversion->needsAttention());
    }

    /**
     * @param  list<string>  $problems
     */
    #[Test]
    #[DataProvider('places')]
    public function it_checks_where_an_included_file_ends_up(string $email, string $file, array $problems): void
    {
        $conversions = $this->convert(['email.mjml' => "<mjml><mj-body>{$email}</mj-body></mjml>", 'file.mjml' => $file]);

        $this->assertSame([], $conversions[0]->problems);
        $this->assertSame($problems, Arr::map($conversions[1]->problems, fn (Problem $problem): string => $problem->toString()));
    }

    #[Test]
    public function it_finds_the_expressions_in_emails_and_the_files_they_include(): void
    {
        $conversions = $this->convert([
            'email.mjml' => "<mjml>{{ name | upper }}\n<mj-include path=\"a.mjml\" />\n<mj-include path=\"a.html\" type=\"html\" /></mjml>",
            'a.mjml' => "<mj-body>\n<mj-raw>{{ email }}</mj-raw></mj-body>",
            'a.html' => "\n\n{{ link }}",
        ]);

        $expressions = Arr::map($conversions, fn (Conversion $conversion): array => Arr::map(
            $conversion->expressions,
            fn (Expression $expression): string => "{$expression->line}: {$expression->text}",
        ));

        $this->assertSame([['1: {{ name | upper }}'], ['2: {{ email }}'], ['3: {{ link }}']], $expressions);
    }

    #[Test]
    public function it_names_the_variables_an_email_needs(): void
    {
        $email = '{{ name }} {{ order.number }} {{ order.total }} {{{ url }}} <!-- <mj-raw>{{ old }}</mj-raw> --> {{ message }}';

        [$conversion] = $this->convert(['email.mjml' => "<mjml><mj-body>{$email}</mj-body></mjml>"]);

        $this->assertSame(['name', 'order', 'url'], $conversion->variables);
        $this->assertSame(['{{ message }}'], Arr::pluck($conversion->expressions, 'text'));
    }

    /**
     * @param  array<string, string>  $files
     * @param  array<string, string>  $failures
     */
    #[Test]
    #[DataProvider('failures')]
    public function it_explains_why_a_file_cannot_be_read(array $files, array $failures): void
    {
        $messages = Collection::make($this->convert($files))
            ->mapWithKeys(fn (Conversion $conversion): array => [$conversion->source->name() => $conversion->failure?->getMessage()])
            ->filter()
            ->all();

        $this->assertSame($failures, $messages);
    }

    /**
     * Emails, and the folder they are converted from.
     *
     * @return array<string, array{string, string}>
     */
    public static function emails(): array
    {
        return [
            'folder around all files' => ['several', ''],
            'folder of the email alone' => ['several', '/emails'],
            'files for the head' => ['head', ''],
            'files with expressions' => ['text', ''],
        ];
    }

    /**
     * Files, and an include of the email they become.
     *
     * @return array<string, array{array<string, string>, string}>
     */
    public static function includes(): array
    {
        $head = '<mjml><mj-head><mj-attributes><mj-include path="a.mjml" /></mj-attributes></mj-head></mjml>';

        return [
            'body' => [
                ['email.mjml' => '<mjml><mj-include path="./body.mjml" /></mjml>', 'body.mjml' => '<mj-body></mj-body>'],
                '<mj-include path="../../body.mjml" />',
            ],
            'inside other components' => [
                ['email.mjml' => $head, 'a.mjml' => '<mj-all color="red" />'],
                '<mj-include path="../../a.mjml" />',
            ],
            'other attributes' => [
                ['email.mjml' => '<mjml><mj-include type="css" path="a.css" css-inline="inline" /></mjml>', 'a.css' => ''],
                '<mj-include type="css" path="../../a.css" css-inline="inline" />',
            ],
            'email in a folder' => [
                ['orders/email.mjml' => '<mjml><mj-include path="../a.mjml" /></mjml>', 'a.mjml' => ''],
                '<mj-include path="../../../a.mjml" />',
            ],
            'special characters' => [
                ['email.mjml' => '<mjml><mj-include path="a/{{ b }} \'c\'.mjml" /></mjml>', "a/{{ b }} 'c'.mjml" => ''],
                '<mj-include path="../../a/%7B%7B%20b%20%7D%7D%20%27c%27.mjml" />',
            ],
        ];
    }

    /**
     * Contents of an email, a file it includes and the mistakes in that.
     *
     * @return array<string, array{string, string, list<string>}>
     */
    public static function places(): array
    {
        $include = '<mj-include path="file.mjml" />';
        $misplaced = 'Line 1 (mj-text) — mj-text cannot be used inside mj-section, only inside: mj-attributes, mj-column, mj-hero';

        return [
            'right place' => ["<mj-section>{$include}</mj-section>", '<mj-column></mj-column>', []],
            'wrong place' => ["<mj-section>{$include}</mj-section>", '<mj-text></mj-text>', [$misplaced]],
            'wrong place in an HTML tag' => ["<mj-raw></mj-raw>{$include}", '<mj-section><p><mj-text></mj-text></p></mj-section>', [
                "Line 1 (p) — Element p doesn't exist or is not registered",
                $misplaced,
            ]],
            'HTML tag' => [$include, '<p></p>', ["Line 1 (p) — Element p doesn't exist or is not registered"]],
            'head' => ["<mj-section>{$include}</mj-section>", '<mj-head><mj-title>John</mj-title></mj-head>', []],
            'whole email' => [$include, '<mjml><mj-body><mj-section></mj-section></mj-body></mjml>', []],
            'whole email without a body' => [$include, '<mjml><mj-head></mj-head></mjml>', []],
        ];
    }

    /**
     * Files, and why some of them can't be read.
     *
     * @return array<string, array{array<string, string>, array<string, string>}>
     */
    public static function failures(): array
    {
        $includes = fn (string $path): string => "<mjml>\n<mj-body><mj-include path=\"{$path}\" /></mj-body></mjml>";

        return [
            'missing file' => [
                ['email.mjml' => $includes('footer.mjml')],
                ['email' => 'Line 2 includes footer.mjml, which does not exist.'],
            ],
            'folder' => [
                ['email.mjml' => $includes('.')],
                ['email' => 'Line 2 includes ., which does not exist.'],
            ],
            'include without a path' => [
                ['email.mjml' => "<mjml>\n<mj-include /></mjml>"],
                ['email' => 'The <mj-include> on line 2 has no path.'],
            ],
            'file that includes itself' => [
                ['email.mjml' => $includes('email.mjml')],
                ['email' => 'Line 2 includes email.mjml, which includes this file as well.'],
            ],
            'files that include each other' => [
                ['email.mjml' => $includes('a.mjml'), 'a.mjml' => $includes('b.mjml'), 'b.mjml' => $includes('a.mjml')],
                [
                    'email' => 'Line 2 includes a.mjml, which could not be read.',
                    'a' => 'Line 2 includes b.mjml, which could not be read.',
                    'b' => 'Line 2 includes a.mjml, which includes this file as well.',
                ],
            ],
            'broken file of two emails' => [
                ['a.mjml' => $includes('footer.mjml'), 'b.mjml' => $includes('footer.mjml'), 'footer.mjml' => '<mj-section'],
                [
                    'a' => 'Line 2 includes footer.mjml, which could not be read.',
                    'b' => 'Line 2 includes footer.mjml, which could not be read.',
                    'footer' => 'The tag on line 1 never ends. A quote or ">" is missing there or in a tag before it.',
                ],
            ],
            'css in another encoding' => [
                ['email.mjml' => '<mjml><mj-include path="a.css" type="css" /></mjml>', 'a.css' => "\xE9"],
                [
                    'email' => 'Line 1 includes a.css, which could not be read.',
                    'a-css' => 'The file is not saved as UTF-8.',
                ],
            ],
            'more than an email' => [
                ['email.mjml' => '<mjml></mjml><mj-section></mj-section>'],
                ['email' => 'The email is not in a single <mjml> tag.'],
            ],
        ];
    }

    /**
     * Write files and convert those with MJML.
     *
     * @param  array<string, string>  $files
     * @return list<Conversion>
     */
    private function convert(array $files): array
    {
        foreach ($files as $name => $contents) {
            File::ensureDirectoryExists(dirname("{$this->folder}/{$name}"));
            File::put("{$this->folder}/{$name}", $contents);
        }

        $sources = Collection::make($files)
            ->keys()
            ->filter(fn (string $name): bool => Str::endsWith($name, '.mjml'))
            ->map(fn (string $name): Source => Source::in($this->folder, "{$this->folder}/{$name}"));

        return Converter::convert(new Filesystem, array_values($sources->all()), "{$this->folder}/views/mail");
    }
}
