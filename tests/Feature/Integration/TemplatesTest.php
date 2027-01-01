<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\Integration;

use Bjnstnkvc\Mjml\Console\TemplateFinder;
use Bjnstnkvc\Mjml\Console\Values\Template;
use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class TemplatesTest extends TestCase
{
    use ComparesWithMjml;

    /**
     * Size from which Gmail cuts off an email, in bytes.
     */
    private const int GMAIL_LIMIT = 102 * 1024;

    #[Test]
    #[DataProvider('templates')]
    public function it_is_described_on_one_short_line(Template $template): void
    {
        $this->assertMatchesRegularExpression('~^.{1,60}$~Du', $template->description());
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_links_to_all_of_its_images_and_no_others(Template $template): void
    {
        $folder = Template::PUBLIC_FOLDER;

        $images = Collection::make($template->images())
            ->map(fn (string $image): string => "{$folder}/{$template->name()}/".basename($image))
            ->sort()
            ->values()
            ->all();

        $links = Str::matchAll("~asset\('([^']+)'\)~", $template->email($template->name()))
            ->unique()
            ->sort()
            ->values()
            ->all();

        $this->assertSame($images, $links);
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_renders_without_mistakes(Template $template): void
    {
        Config::set('mjml.validation', 'strict');

        $html = $this->html($template->email($template->name()));

        $this->assertStringStartsWith('<!doctype html>', $html);
        $this->assertLessThan(self::GMAIL_LIMIT, strlen($html));
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_follows_the_theme(Template $template): void
    {
        Config::set('mjml.themes.default', [
            'primary' => '#0c4a6e',
            'accent' => '#be185d',
            'text' => '#3f3f46',
            'font' => 'Verdana, sans-serif',
        ]);

        $html = $this->html($template->email($template->name()));

        $this->assertStringNotContainsString('var(', $html);
        $this->assertDoesNotMatchRegularExpression('~#c2410c|#525252|(?<!Ubuntu, )Helvetica~i', $html);
        $this->assertMatchesRegularExpression('~#0c4a6e|Verdana~', $html);
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_decides_itself_which_links_are_underlined(Template $template): void
    {
        $document = new DOMDocument;
        $document->loadHTML($this->html($template->email($template->name())), LIBXML_NOERROR);

        $links = (new DOMXPath($document))->query('//a[normalize-space() and not(contains(@style, "text-decoration"))]') ?: [];

        $this->assertSame([], Collection::make($links)->pluck('textContent')->all());
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_renders_the_same_with_the_tags_of_blade(Template $template): void
    {
        $html = $this->html($template->email($template->name()));

        Config::set('mjml.tags', false);

        $this->assertSameMarkup($html, $this->html($template->email($template->name())));
    }

    /**
     * Templates of the package.
     *
     * @return array<string, array{Template}>
     */
    public static function templates(): array
    {
        return Collection::make((new TemplateFinder)->all())
            ->map(fn (Template $template): array => [$template])
            ->all();
    }
}
