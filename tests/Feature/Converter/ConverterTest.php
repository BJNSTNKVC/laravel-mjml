<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\Converter;

use Bjnstnkvc\Mjml\Converter\Converter;
use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Syntax;
use Bjnstnkvc\Mjml\Converter\Translation\Syntaxes\Handlebars;
use Bjnstnkvc\Mjml\Converter\Translation\Syntaxes\Jinja;
use Bjnstnkvc\Mjml\Converter\Translation\Syntaxes\Nunjucks;
use Bjnstnkvc\Mjml\Converter\Translation\Syntaxes\Twig;
use Bjnstnkvc\Mjml\Converter\Translation\Syntaxes\Variables;
use Bjnstnkvc\Mjml\Converter\Values\Conversion;
use Bjnstnkvc\Mjml\Converter\Values\Expression;
use Bjnstnkvc\Mjml\Converter\Values\Source;
use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Bjnstnkvc\Mjml\Validation\Problem;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Config;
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

        $data = ['name' => '{{ $name }}', 'id' => '{{ id }}'];

        $this->assertSameMarkup(File::get(self::FIXTURES."/emails/{$email}.html"), View::file($view, $data)->render());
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
            'a.mjml' => "<mj-body>\n<mj-raw>{{ email }} {{#if vip}}</mj-raw>\n<mj-include path=\"a.css\" type=\"css\" /></mj-body>",
            'a.html' => "{{ link }}\n\n{{ link | lower }}",
            'a.css' => 'p { color: {{ color }} }',
        ]);

        $expressions = Arr::map($conversions, fn (Conversion $conversion): array => Arr::map(
            $conversion->expressions,
            fn (Expression $expression): string => "{$expression->line}: {$expression->text}",
        ));

        $this->assertSame([
            ['1: {{ name | upper }}'],
            ['2: {{#if vip}}'],
            ['1: {{ color }}'],
            ['3: {{ link | lower }}'],
        ], $expressions);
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
     * @param  list<string>  $variables
     */
    #[Test]
    #[DataProvider('data')]
    public function it_passes_the_variables_of_a_file_on_to_it(string $include, array $files, string $expected, array $variables): void
    {
        foreach (self::syntaxes() as $syntax) {
            [$conversion] = $this->convert(['email.mjml' => "<mjml><mj-body>{$include}</mj-body></mjml>", ...$files], $syntax);

            $this->assertStringContainsString("        {$expected}\n", $conversion->blade ?? '', $syntax->name());
            $this->assertSame($variables, $conversion->variables, $syntax->name());
        }
    }

    #[Test]
    public function it_fills_in_the_comments_and_texts_of_a_file(): void
    {
        foreach (self::syntaxes() as $syntax) {
            [$conversion] = $this->convert([
                'email.mjml' => '<mjml><mj-body><mj-include path="a.mjml" /></mj-body></mjml>',
                'a.mjml' => '<!-- {{ name }} --><mj-section><mj-column>{{ note }}<mj-text>{{ order.id }}</mj-text></mj-column></mj-section>',
            ], $syntax);

            $view = "{$this->folder}/views/mail/{$syntax->name()}.blade.php";

            File::put($view, (string) $conversion->blade);

            $email = View::file($view, ['name' => 'John', 'note' => 'Lorem', 'order' => ['id' => 42]])->render();

            $this->assertSame(['name', 'note', 'order'], $conversion->variables, $syntax->name());
            $this->assertStringContainsString('<!-- John -->', $email, $syntax->name());
            $this->assertStringContainsString('>42</div>', $email, $syntax->name());
            $this->assertStringNotContainsString('{{', $email, $syntax->name());
        }
    }

    #[Test]
    public function it_only_names_the_variables_that_an_email_prints(): void
    {
        $body = '<mj-section {{a}}="{{ b }}"><mj-include path="a.mjml" data="{{ c }}" /></mj-section><!-- <mj-raw>{{ d }}</mj-raw> -->';

        foreach (self::syntaxes() as $syntax) {
            [$conversion] = $this->convert([
                'email.mjml' => "{{ e }}<!-- {{ f }} --><mjml lang=\"{{ name }}\"><mj-body>{$body}</mj-body></mjml>",
                'a.mjml' => '<mj-column></mj-column>',
            ], $syntax);

            $this->assertSame(['name'], $conversion->variables, $syntax->name());
            $this->assertSame([], $conversion->expressions, $syntax->name());
            $this->assertStringContainsString('Attribute {{a}} has a name', self::problems($conversion), $syntax->name());
        }
    }

    #[Test]
    public function it_names_a_component_with_a_placeholder_in_its_name_as_written(): void
    {
        foreach (self::syntaxes() as $syntax) {
            [$conversion] = $this->convert(['email.mjml' => '<mjml><mj-body><mj-{{a}}>John</mj-{{a}}></mj-body></mjml>'], $syntax);

            $this->assertSame(['mj-{{a}}'], $conversion->missing, $syntax->name());
            $this->assertCount(1, $conversion->problems, $syntax->name());
            $this->assertStringContainsString('mj-{{a}} is not part of MJML', self::problems($conversion), $syntax->name());
        }
    }

    #[Test]
    public function it_passes_variables_on_to_every_email_that_includes_a_file(): void
    {
        $include = '<mj-include path="footer.mjml" />';

        $conversions = $this->convert([
            'a.mjml' => "<mjml><mj-body><mj-raw>{{ email }}</mj-raw>{$include}</mj-body></mjml>",
            'b.mjml' => "<mjml><mj-body>{$include}{$include}</mj-body></mjml>",
            'footer.mjml' => '<mj-raw>{{ name }} {!! $email !!}</mj-raw>',
        ]);

        $this->assertSame([['email', 'name'], ['name', 'email'], ['name', 'email']], Arr::pluck($conversions, 'variables'));
    }

    #[Test]
    public function it_passes_variables_on_with_mjml_tags_turned_off(): void
    {
        Config::set('mjml.tags', false);

        [$conversion] = $this->convert([
            'email.mjml' => '<mjml><mj-body><mj-include path="a.mjml" /></mj-body></mjml>',
            'a.mjml' => '<mj-raw>{{ name }}</mj-raw>',
        ]);

        $this->assertStringContainsString('<x-mj-include path="../../a.mjml" :data="[\'name\' => $name]" />', $conversion->blade ?? '');
    }

    #[Test]
    public function it_renders_files_as_if_they_were_in_the_email(): void
    {
        $text = '<mj-column><mj-text color="{{ color }}">{{ user.name }} {{{ intro }}} {{ message }}</mj-text></mj-column>';

        $conversions = $this->convert([
            'whole.mjml' => "<mjml><mj-body><mj-section>{$text}<mj-column><mj-text>{{ intro }}</mj-text></mj-column></mj-section></mj-body></mjml>",
            'split.mjml' => '<mjml><mj-body><mj-include path="section.mjml" /></mj-body></mjml>',
            'section.mjml' => '<mj-section><mj-include path="text.mjml" /><mj-column><mj-text>{{ intro }}</mj-text></mj-column></mj-section>',
            'text.mjml' => $text,
        ]);

        $emails = Collection::make($conversions)
            ->filter(fn (Conversion $conversion): bool => $conversion->blade !== null)
            ->map(function (Conversion $conversion): string {
                $view = "{$this->folder}/views/mail/{$conversion->source->name()}.blade.php";

                File::put($view, (string) $conversion->blade);

                return View::file($view, ['color' => '#ff0000', 'user' => ['name' => 'John & Jane'], 'intro' => '<b>Hi</b>'])->render();
            })
            ->values();

        $this->assertCount(2, $emails);
        $this->assertStringContainsString('John &amp; Jane <b>Hi</b> {{ message }}', $emails[0]);
        $this->assertSameMarkup($emails[0], $emails[1]);
    }

    #[Test]
    #[DataProvider('bladeTags')]
    public function it_leaves_out_the_tags_of_blade_components(string $contents, string $expected): void
    {
        foreach (self::syntaxes() as $syntax) {
            [$conversion, $official] = $this->convert([
                'a.mjml' => "<mjml><mj-body>{$contents}</mj-body></mjml>",
                'b.mjml' => "<mjml><mj-body>{$expected}</mj-body></mjml>",
            ], $syntax);

            $this->assertSame($official->blade, $conversion->blade);
            $this->assertSame([], $conversion->variables);
            $this->assertStringContainsString('is not part of MJML, so it is left out', self::problems($conversion));
            $this->assertStringContainsString('</html>', $this->html((string) $conversion->blade));
        }
    }

    #[Test]
    public function it_keeps_blocks_whole_around_the_tags_of_blade_components(): void
    {
        [$conversion] = $this->convert([
            'email.mjml' => '<mjml><mj-body><x-box>{{#if vip}}</x-box><mj-section></mj-section>{{/if}}</mj-body></mjml>',
        ], new Handlebars);

        $this->assertSame([], $conversion->expressions);
        $this->assertStringNotContainsString('x-box', (string) $conversion->blade);
    }

    #[Test]
    public function it_renders_an_email_that_includes_the_tags_of_blade_components(): void
    {
        [$conversion, $included] = $this->convert([
            'email.mjml' => '<mjml><mj-body><mj-include path="a.mjml" /></mj-body></mjml>',
            'a.mjml' => '<mj-section><mj-column><x-alert /><x- <mj-text>John</mj-text></mj-column></mj-section>',
        ]);

        $view = "{$this->folder}/views/mail/email.blade.php";

        File::put($view, (string) $conversion->blade);

        $this->assertStringContainsString('</html>', View::file($view)->render());
        $this->assertStringContainsString("Element x-alert doesn't exist", self::problems($included));
    }

    #[Test]
    public function it_converts_files_in_a_template_language(): void
    {
        $email = <<<'MJML'
            <mjml>
              <mj-body>
                {{#each customers}}
                <mj-include path="./parts/{{!-- a --}}customer.mjml" />
                <mj-include path="./parts/note.html" type="html" />
                {{/each}}
                <mj-section><mj-text {{b}} pading="{{c}}">{{upper d}}</mj-text></mj-section>
                <mj-chart />
              </mj-body>
            </mjml>
            MJML;

        [$conversion, $customer, $styles, $note] = $this->convert([
            'email.mjml' => Str::replace('{{!-- a --}}', '', $email),
            'parts/customer.mjml' => "<mj-text>{{name}} {{#if vip}}{{shop}}{{/if}} {{this.size}}</mj-text>\n<mj-include path=\"./styles.css\" type=\"css\" />",
            'parts/note.html' => '<p>{{ note }} {{../name}} {{! Hidden }}</p>',
            'parts/styles.css' => "a {}\n.a { color: {{color}}; }",
        ], new Handlebars);

        $this->assertStringContainsString(<<<'BLADE'
                    @foreach($customers ?? [] as $customer)
                        <mj-include
                            path="../../parts/customer.mjml"
                            :data="['name' => data_get($customer, 'name'), 'shop' => data_get($customer, 'shop')]"
                        />
            BLADE, (string) $conversion->blade);
        $this->assertStringContainsString(":data=\"['note' => data_get(\$customer, 'note')]\"", (string) $conversion->blade);
        $this->assertSame(['customers', 'c'], $conversion->variables);
        $this->assertSame(['{{upper d}}'], self::expressions($conversion));
        $this->assertSame(['mj-chart'], $conversion->missing);
        $this->assertStringContainsString('Attribute pading is illegal', self::problems($conversion));
        $this->assertStringContainsString('Attribute {{b}} has a name', self::problems($conversion));

        $this->assertNull($customer->blade);
        $this->assertSame(['name', 'shop'], $customer->variables);
        $this->assertSame(['{{#if vip}}', '{{/if}}', '{{this.size}}'], self::expressions($customer));

        $this->assertSame(['note'], $note->variables);
        $this->assertSame(['{{../name}}', '{{! Hidden }}'], self::expressions($note));

        $this->assertSame([], $styles->variables);
        $this->assertSame([2], Arr::map($styles->expressions, fn (Expression $expression): int => $expression->line));
    }

    /**
     * @param  array<string, string>  $files
     * @param  array<string, string>  $failures
     */
    #[Test]
    #[DataProvider('failures')]
    public function it_explains_why_a_file_cannot_be_read(array $files, array $failures): void
    {
        foreach (self::syntaxes() as $syntax) {
            $messages = Collection::make($this->convert($files, $syntax))
                ->mapWithKeys(fn (Conversion $conversion): array => [$conversion->source->name() => $conversion->failure?->getMessage()])
                ->filter()
                ->all();

            $this->assertSame($failures, $messages, $syntax->name());
        }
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
     * Contents with the tags of Blade components, and without them.
     *
     * @return array<string, array{string, string}>
     */
    public static function bladeTags(): array
    {
        $text = '<mj-text>John</mj-text>';
        $section = "<mj-section><mj-column>{$text}</mj-column></mj-section>";

        return [
            'empty tag' => ["<mj-section><mj-column><x-alert />{$text}</mj-column></mj-section>", $section],
            'tag with a colon' => ["<x:alert></x:alert>{$section}", $section],
            'attributes' => ["<x-alert :type=\"exit()\" title=\"{{ name }}\" />{$section}", $section],
            'component of Laravel' => ["<x-dynamic-component component=\"mj-text\" />{$section}", $section],
            'around components' => ["<x-box><x-slot name=\"a\">{$section}</x-slot></x-box>", $section],
            'inside an HTML tag' => ["<div><x-alert /></div>{$section}", "<div></div>{$section}"],
            'tag cut short' => ["<mj-section><mj-column><x- <mj-text>John</mj-text>{$text}</mj-column></mj-section>", "<mj-section><mj-column>John{$text}</mj-column></mj-section>"],
            'tag cut short in front of another' => ["<mj-section><mj-column><x-<mj-text>{$text}</mj-column></mj-section>", $section],
        ];
    }

    /**
     * Include, the files it loads, how it is written and the variables it needs.
     *
     * @return array<string, array{string, array<string, string>, string, list<string>}>
     */
    public static function data(): array
    {
        $include = '<mj-include path="a.mjml" />';
        $plain = '<mj-include path="../../a.mjml" />';
        $named = '<mj-include path="../../a.mjml" :data="[\'name\' => $name]" />';

        return [
            'no variables' => [$include, ['a.mjml' => '<mj-raw>John</mj-raw>'], $plain, []],
            'text' => [$include, ['a.mjml' => '<mj-raw>{{ name }}</mj-raw>'], $named, ['name']],
            'text between tags' => [$include, ['a.mjml' => '<mj-raw></mj-raw>{{ name }}'], $named, ['name']],
            'attribute' => [$include, ['a.mjml' => '<mj-image src="{{ name }}.png" />'], $named, ['name']],
            'comment' => [$include, ['a.mjml' => '<!-- {{ name }} -->'], $named, ['name']],
            'comment with components' => [$include, ['a.mjml' => '<!-- <mj-raw>{{ name }}</mj-raw> -->'], $named, ['name']],
            'attributes of a whole email' => [$include, ['a.mjml' => '<mjml lang="{{ lang }}"><mj-body width="{{ width }}"></mj-body></mjml>'], $plain, []],
            'several variables' => [
                $include,
                ['a.mjml' => '<mj-section background-color="{{ color }}"><mj-text>{{ order.id }} {{ order.text }}</mj-text></mj-section>'],
                '<mj-include path="../../a.mjml" :data="[\'color\' => $color, \'order\' => $order]" />',
                ['color', 'order'],
            ],
            'reserved name' => [$include, ['a.mjml' => '<mj-raw>{{ message }}</mj-raw>'], $plain, []],
            'file of a file' => [
                $include,
                ['a.mjml' => '<mj-section><mj-include path="b.mjml" /></mj-section>', 'b.mjml' => '<mj-text>{{ name }}</mj-text>'],
                $named,
                ['name'],
            ],
            'whole email' => [
                $include,
                ['a.mjml' => '<!-- {{ note }} --><mjml lang="{{ lang }}"><mj-body width="{{ width }}"><mj-raw>{{ name }}</mj-raw></mj-body></mjml>'],
                $named,
                ['name'],
            ],
            'file of a whole email' => [
                $include,
                ['a.mjml' => '<mjml><mj-include path="b.mjml" /></mjml>', 'b.mjml' => '<mj-head><mj-title>{{ name }}</mj-title></mj-head>'],
                $named,
                ['name'],
            ],
            'html' => [
                '<mj-include path="a.html" type="html" />',
                ['a.html' => '<b>{{ name }}</b>'],
                '<mj-include path="../../a.html" type="html" :data="[\'name\' => $name]" />',
                ['name'],
            ],
            'css' => [
                '<mj-include path="a.css" type="css" />',
                ['a.css' => 'p { color: {{ color }} }'],
                '<mj-include path="../../a.css" type="css" />',
                [],
            ],
            'attribute mjml does not have' => ['<mj-include path="a.mjml" data="John" />', ['a.mjml' => ''], $plain, []],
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
            'more than an included email' => [
                ['email.mjml' => $includes('footer.mjml'), 'footer.mjml' => '<mjml></mjml><mj-section></mj-section>'],
                [
                    'email' => 'Line 2 includes footer.mjml, which could not be read.',
                    'footer' => 'The email is not in a single <mjml> tag.',
                ],
            ],
            'more than an email' => [
                ['email.mjml' => '<mjml></mjml><mj-section></mj-section>'],
                ['email' => 'The email is not in a single <mjml> tag.'],
            ],
        ];
    }

    /**
     * Template languages, and the syntax for files without one.
     *
     * @return list<Syntax>
     */
    private static function syntaxes(): array
    {
        return [new Variables, new Handlebars, new Jinja, new Nunjucks, new Twig];
    }

    /**
     * Mistakes in a file, one per line.
     */
    private static function problems(Conversion $conversion): string
    {
        return Collection::make($conversion->problems)
            ->map(fn (Problem $problem): string => $problem->toString())
            ->implode("\n");
    }

    /**
     * Expressions that a file keeps as text.
     *
     * @return array<int, string>
     */
    private static function expressions(Conversion $conversion): array
    {
        return Arr::map($conversion->expressions, fn (Expression $expression): string => $expression->text);
    }

    /**
     * Write files and convert those with MJML.
     *
     * @param  array<string, string>  $files
     * @return list<Conversion>
     */
    private function convert(array $files, Syntax $syntax = new Variables): array
    {
        foreach ($files as $name => $contents) {
            File::ensureDirectoryExists(dirname("{$this->folder}/{$name}"));
            File::put("{$this->folder}/{$name}", $contents);
        }

        $sources = Collection::make($files)
            ->keys()
            ->filter(fn (string $name): bool => Str::endsWith($name, '.mjml'))
            ->map(fn (string $name): Source => Source::in($this->folder, "{$this->folder}/{$name}"));

        return Converter::convert(new Filesystem, array_values($sources->all()), "{$this->folder}/views/mail", $syntax);
    }
}
