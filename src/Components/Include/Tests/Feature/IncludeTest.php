<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Include\Tests\Feature;

use Bjnstnkvc\Mjml\Components\Spacer\View\Components\Spacer;
use Bjnstnkvc\Mjml\Enums\Side;
use Bjnstnkvc\Mjml\Exceptions\InvalidMarkup;
use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Bjnstnkvc\Mjml\Validation\Validator;
use Bjnstnkvc\Mjml\View\Placeholders;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\View\ComponentAttributeBag;
use Illuminate\View\ViewException;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class IncludeTest extends TestCase
{
    use ComparesWithMjml;

    /**
     * Folder with the emails and the files they include.
     */
    private const string FIXTURES = __DIR__.'/../Fixtures';

    /**
     * Folder with the views and the files they include.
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

        File::makeDirectory($this->folder);
        View::addLocation($this->folder);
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
    #[DataProvider('paths')]
    public function it_finds_a_file_from_the_folder_of_the_view(string $path, string $file): void
    {
        $email = $this->email("<mj-include path=\"{$path}\" />", [$file => self::section('John Doe')]);

        $this->assertStringContainsString('John Doe</div>', $email);
    }

    #[Test]
    public function it_finds_a_file_from_the_folder_of_the_partial_it_is_in(): void
    {
        $email = $this->email("@include('partials.footer')", [
            'partials/footer.blade.php' => '<mj-include path="footer.mjml" />',
            'partials/footer.mjml' => self::section('John Doe'),
        ]);

        $this->assertStringContainsString('John Doe</div>', $email);
    }

    #[Test]
    public function it_finds_a_file_from_the_root_of_the_app_without_a_view(): void
    {
        $this->write(['footer.mjml' => self::section('John Doe')]);
        App::setBasePath($this->folder);

        $email = $this->html('<mjml><mj-body><mj-include path="footer.mjml" /></mj-body></mjml>');

        $this->assertStringContainsString('John Doe</div>', $email);
    }

    #[Test]
    public function it_takes_its_attributes_from_blade(): void
    {
        $email = $this->email('<mj-include :path="$file" {{ $attributes }} />', [
            'name.html' => '<p>John Doe</p>',
        ], ['file' => 'name.html', 'attributes' => new ComponentAttributeBag(['type' => 'html'])]);

        $this->assertStringContainsString('<p>John Doe</p>', $email);
    }

    #[Test]
    public function it_adds_to_the_head_from_a_partial(): void
    {
        $email = $this->email('<mj-include path="a.mjml" /><mj-include path="b.mjml" />', [
            'a.mjml' => '<mjml><mj-head><mj-style>.a { margin: 0; }</mj-style></mj-head></mjml>',
            'b.mjml' => '<mjml><mj-head><mj-title>John Doe</mj-title><mj-style>.b { margin: 0; }</mj-style></mj-head></mjml>',
        ]);

        $this->assertStringContainsString('<title>John Doe</title>', $email);
        $this->assertMatchesRegularExpression('~\.a { margin: 0; }\s*\.b { margin: 0; }\s*</style>\s*</head>~', $email);
    }

    #[Test]
    public function it_adds_a_head_before_the_one_of_the_email(): void
    {
        $this->write([
            'email.blade.php' => '<mjml><mj-include path="head.mjml" /><mj-head><mj-title>Jane Doe</mj-title></mj-head><mj-body></mj-body></mjml>',
            'head.mjml' => '<mj-head><mj-title>John Doe</mj-title><mj-preview>Lorem ipsum</mj-preview></mj-head>',
        ]);

        $email = $this->render([]);

        $this->assertStringContainsString('<title>Jane Doe</title>', $email);
        $this->assertStringContainsString('Lorem ipsum', $email);
    }

    #[Test]
    public function it_shares_the_width_with_the_columns_around_it(): void
    {
        $email = $this->email('<mj-section><mj-column></mj-column><mj-include path="columns.mjml" /></mj-section>', [
            'columns.mjml' => '<mj-column></mj-column><mj-column></mj-column>',
        ]);

        $this->assertSame(3, Str::substrCount($email, 'class="mj-column-per-33-333333333333336 '));
    }

    #[Test]
    public function it_loads_a_file_as_often_as_it_is_included(): void
    {
        $email = $this->email("@foreach([1, 2, 3] as \$number)\n<mj-include path=\"footer.mjml\" />\n@endforeach", [
            'footer.mjml' => self::section('John Doe'),
        ]);

        $this->assertSame(3, Str::substrCount($email, 'John Doe</div>'));
    }

    #[Test]
    public function it_uses_components_the_app_registers(): void
    {
        Blade::component(Spacer::class, 'mj-gap');

        $email = $this->email('<mj-section><mj-column><mj-include path="gap.mjml" /></mj-column></mj-section>', [
            'gap.mjml' => '<mj-gap height="33px" />',
        ]);

        $this->assertStringContainsString('height:33px;', $email);
    }

    #[Test]
    #[DataProvider('contents')]
    public function it_fills_in_data_as_a_blade_partial_does(string $contents): void
    {
        $data = [
            'name' => 'John & "Jane" <Doe>',
            'message' => "John's",
            'html' => '<b class="a">Lorem &amp; ipsum</b>',
            'markup' => new HtmlString('<i>Dolor</i>'),
            'url' => 'https://example.com/?a=1&b=2',
            'color' => '#f00',
            'width' => 120,
            'side' => Side::Right,
            'isPaid' => true,
            'nothing' => null,
            'code' => '{{ $name }} @if(true) {!! $html !!} <?php echo 1 ?>',
        ];
        $variables = Collection::make($data)
            ->keys()
            ->map(fn (string $name): string => "'{$name}' => \${$name}")
            ->implode(', ');

        $body = "@if(\$isPartial) @include('footer') @else <mj-include path=\"footer.mjml\" :data=\"[{$variables}]\" /> @endif";
        $partial = $this->email($body, [
            'footer.blade.php' => $contents,
            'footer.mjml' => $contents,
        ], [...$data, 'isPartial' => true]);
        $included = $this->render([...$data, 'isPartial' => false]);

        $this->assertSameMarkup($partial, $included);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    #[Test]
    #[DataProvider('placeholders')]
    public function it_only_fills_in_the_variables_it_has(string $placeholder, array $data, string $text): void
    {
        $email = $this->email('<mj-include path="footer.mjml" :data="$data" />', [
            'footer.mjml' => self::section($placeholder),
        ], ['data' => $data]);

        $this->assertStringContainsString(">{$text}</div>", $email);
    }

    #[Test]
    public function it_passes_its_data_on_to_the_files_of_a_file(): void
    {
        $email = $this->email('<mj-include path="footer.mjml" :data="[\'name\' => $name]" />', [
            'footer.mjml' => self::section('{{ name }}').'<mj-include path="partials/logo.mjml" />',
            'partials/logo.mjml' => self::section('Logo of {{ name }}'),
        ], ['name' => '{{ name }}']);

        $this->assertStringContainsString('>{{ name }}</div>', $email);
        $this->assertStringContainsString('>Logo of {{ name }}</div>', $email);
    }

    #[Test]
    public function it_fills_in_the_head_of_a_file(): void
    {
        $email = $this->email('<mj-include path="footer.mjml" :data="[\'name\' => \'John\', \'color\' => \'#ff0000\']" />', [
            'footer.mjml' => '<mjml><mj-head><mj-title>Hi {{ name }}</mj-title><mj-attributes><mj-text color="{{ color }}" /></mj-attributes></mj-head>'
                .'<mj-body>'.self::section('Lorem').'</mj-body></mjml>',
        ]);

        $this->assertStringContainsString('<title>Hi John</title>', $email);
        $this->assertStringContainsString('color:#ff0000;', $email);
    }

    #[Test]
    public function it_fills_in_html_but_not_css(): void
    {
        $data = ['name' => 'John & Jane', 'color' => 'red'];

        $email = $this->email('<mj-include path="name.html" type="html" :data="$data" /><mj-include path="styles.css" type="css" :data="$data" />', [
            'name.html' => '<p>{{ name }}</p>',
            'styles.css' => 'p { color: {{ color }}; }',
        ], ['data' => $data]);

        $this->assertStringContainsString('<p>John &amp; Jane</p>', $email);
        $this->assertStringContainsString('p { color: {{ color }}; }', $email);
    }

    #[Test]
    public function it_takes_its_data_from_an_attribute_bag(): void
    {
        $email = $this->email('<mj-include path="footer.mjml" {{ $attributes }} />', [
            'footer.mjml' => self::section('{{ name }}'),
        ], ['attributes' => new ComponentAttributeBag(['data' => ['name' => 'John Doe']])]);

        $this->assertStringContainsString('John Doe</div>', $email);
    }

    #[Test]
    public function it_never_picks_a_file_by_its_data(): void
    {
        $this->expectException(ViewException::class);
        $this->expectExceptionMessage('footer.mjml: Line 1 includes {{ name }}.mjml, which does not exist.');

        $this->email('<mj-include path="footer.mjml" :data="[\'name\' => \'logo\']" />', [
            'footer.mjml' => '<mj-include path="{{ name }}.mjml" />',
            'logo.mjml' => self::section('John Doe'),
        ]);
    }

    /**
     * @param  array<string, string>  $files
     */
    #[Test]
    #[DataProvider('failures')]
    public function it_explains_why_a_file_cannot_be_loaded(string $include, array $files, string $message): void
    {
        $this->expectException(ViewException::class);
        $this->expectExceptionMessage(Str::replace('{folder}', $this->folder, $message));

        $this->email($include, $files);
    }

    #[Test]
    public function it_reports_the_mistakes_in_a_file(): void
    {
        Config::set('mjml.validation', 'strict');

        try {
            $this->email('<mj-include path="footer.mjml" />', [
                'footer.mjml' => "<mj-section pading=\"0\">\n<mj-text>Hi</mj-text>\n<mj-chart><b>1</b></mj-chart><br>\n</mj-wrapper></mj-section>",
            ]);
            $this->fail('The mistakes were not reported.');
        } catch (ViewException $exception) {
            $this->assertInstanceOf(InvalidMarkup::class, $exception->getPrevious());
            $this->assertStringContainsString(Str::replace('{file}', "{$this->folder}/footer.mjml", <<<'TEXT'
                The email has invalid markup:
                Line 4 of {file} (mj-wrapper) — </mj-wrapper> closes nothing
                Line 1 of {file} (mj-section) — Attribute pading is illegal
                Line 1 of {file} (mj-section) — Element mj-chart doesn't exist or is not registered
                Line 1 of {file} (mj-section) — Element b doesn't exist or is not registered
                Line 1 of {file} (mj-section) — Element br doesn't exist or is not registered
                Line 2 of {file} (mj-text) — mj-text cannot be used inside mj-section, only inside: mj-attributes, mj-column, mj-hero
                TEXT), $exception->getMessage());
        }
    }

    #[Test]
    public function it_is_reported_outside_of_an_email(): void
    {
        Config::set('mjml.validation', 'strict');

        $this->write(['styles.css' => '', 'email.blade.php' => '<mj-include path="styles.css" type="css" />']);

        $this->expectException(InvalidMarkup::class);
        $this->expectExceptionMessage('mj-include cannot be used without mjml around it');

        Validator::sent($this->render([]), App::make(Placeholders::class));
    }

    #[Test]
    #[DataProvider('fixtures')]
    public function it_matches_the_official_output(string $name): void
    {
        View::addExtension('mjml', 'blade');

        $email = View::file(self::FIXTURES."/emails/{$name}.mjml")->render();

        $this->assertSameMarkup(File::get(self::FIXTURES."/emails/{$name}.html"), $email);
    }

    /**
     * Paths as written, and the files they are for.
     *
     * @return array<string, array{string, string}>
     */
    public static function paths(): array
    {
        return [
            'same folder' => ['footer.mjml', 'footer.mjml'],
            'same folder with a dot' => ['./footer.mjml', 'footer.mjml'],
            'folder below it' => ['partials/footer.mjml', 'partials/footer.mjml'],
            'encoded characters' => ['the%20footer.mjml', 'the footer.mjml'],
        ];
    }

    /**
     * Contents that Blade and MJML files can share.
     *
     * @return array<string, array{string}>
     */
    public static function contents(): array
    {
        return [
            'text' => [self::section('{{ $name }}, {{$message}} {{ $width }} {{ $isPaid }} {{ $nothing }} {{ $side }}')],
            'html' => [self::section('{!! $html !!} {{ $markup }} {!! $markup !!} {!! $width !!} {!! $nothing !!}')],
            'text that looks like code' => [self::section('{{ $code }} {!! $code !!}')],
            'attributes of components' => [
                '<mj-section background-color="{{ $color }}"><mj-column css-class="{{ $nothing }}">'
                .'<mj-image src="{{ $url }}" alt="Photo of {{ $name }}" width="{{ $width }}px" align="{{ $side }}" />'
                .'<mj-button href="{!! $url !!}&c=3" title="{{ $message }}">{{ $name }}</mj-button>'
                .'</mj-column></mj-section>',
            ],
            'attributes of html' => [self::section('<a href="{{ $url }}" title="{{ $name }}">{{ $message }}</a>')],
            'comments' => ['<!-- {{ $name }} -->'],
            'text between components' => ['{{ $name }}'.self::section('John')],
        ];
    }

    /**
     * Placeholders with data, and what readers see.
     *
     * @return array<string, array{string, array<string, mixed>, string}>
     */
    public static function placeholders(): array
    {
        return [
            'without a dollar sign' => ['{{ name }}', ['name' => 'John'], 'John'],
            'html' => ['{{{ name }}}', ['name' => '<b>John</b>'], '<b>John</b>'],
            'path' => ['{{ order.number }}', ['order' => ['number' => 12]], '12'],
            'path that leads nowhere' => ['No. {{ order.total }}', ['order' => ['number' => 12]], 'No.'],
            'name views cannot have' => ['{{ message }}', ['message' => 'Hello'], 'Hello'],
            'sign in front' => ['@{{ name }}', ['name' => 'John'], '@John'],
            'another name' => ['{{ name }} {{ unsubscribe_url }}', ['name' => 'John'], 'John {{ unsubscribe_url }}'],
            'name in another case' => ['{{ Name }}', ['name' => 'John'], '{{ Name }}'],
            'condition' => ['{{#if name}}{{ name }}{{/if}}', ['name' => 'John'], '{{#if name}}John{{/if}}'],
            'filter' => ['{{ name | upper }}', ['name' => 'John'], '{{ name | upper }}'],
            'function' => ['{{ phpinfo() }}', ['phpinfo' => 'John'], '{{ phpinfo() }}'],
            'no data' => ['{{ name }}', [], '{{ name }}'],
        ];
    }

    /**
     * Includes with their files, and why they fail.
     *
     * @return array<string, array{string, array<string, string>, string}>
     */
    public static function failures(): array
    {
        return [
            'no path' => ['<mj-include />', [], 'The <mj-include> has no path.'],
            'missing file' => ['<mj-include path="footer.mjml" />', [], 'The email includes footer.mjml, which does not exist.'],
            'folder' => ['<mj-include path="." />', [], 'The email includes ., which does not exist.'],
            'missing file of a file' => [
                '<mj-include path="footer.mjml" />',
                ['footer.mjml' => "\n<mj-include path=\"logo.mjml\" />"],
                '{folder}/footer.mjml: Line 2 includes logo.mjml, which does not exist.',
            ],
            'file that includes itself' => [
                '<mj-include path="footer.mjml" />',
                ['footer.mjml' => '<mj-include path="./footer.mjml" />'],
                '{folder}/footer.mjml: Line 1 includes ./footer.mjml, which includes this file as well.',
            ],
            'broken file of a file' => [
                '<mj-include path="footer.mjml" />',
                ['footer.mjml' => '<mj-include path="logo.mjml" />', 'logo.mjml' => '<mj-image'],
                '{folder}/logo.mjml: The tag on line 1 never ends.',
            ],
            'css in another encoding' => [
                '<mj-include path="styles.css" type="css" />',
                ['styles.css' => "\xE9"],
                '{folder}/styles.css: The file is not saved as UTF-8.',
            ],
            'value that is no text' => [
                '<mj-include path="footer.mjml" :data="[\'order\' => [\'number\' => 12]]" />',
                ['footer.mjml' => self::section('{{ order }}')],
                "{folder}/footer.mjml: The value of {{ order }} is not text, so it can't be shown.",
            ],
        ];
    }

    /**
     * Names of the emails.
     *
     * @return array<string, array{string}>
     */
    public static function fixtures(): array
    {
        return [
            'files of every type' => ['several'],
            'files in the head' => ['head'],
            'text that looks like blade' => ['text'],
        ];
    }

    /**
     * Section with a text in it.
     */
    private static function section(string $text): string
    {
        return "<mj-section><mj-column><mj-text>{$text}</mj-text></mj-column></mj-section>";
    }

    /**
     * Render an email with files next to its view.
     *
     * @param  array<string, string>  $files
     * @param  array<string, mixed>  $data
     */
    private function email(string $body, array $files, array $data = []): string
    {
        $this->write([...$files, 'email.blade.php' => "<mjml><mj-body>{$body}</mj-body></mjml>"]);

        return $this->render($data);
    }

    /**
     * Render the view of the email.
     *
     * @param  array<string, mixed>  $data
     */
    private function render(array $data): string
    {
        /** @var view-string $view */
        $view = 'email';

        return View::make($view, $data)->render();
    }

    /**
     * Write files to the folder.
     *
     * @param  array<string, string>  $files
     */
    private function write(array $files): void
    {
        foreach ($files as $name => $contents) {
            File::ensureDirectoryExists(dirname("{$this->folder}/{$name}"));
            File::put("{$this->folder}/{$name}", $contents);
        }
    }
}
