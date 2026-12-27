<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Converter\Values;

use Bjnstnkvc\Mjml\Converter\Values\Inclusion;
use Bjnstnkvc\Mjml\Converter\Values\Source;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class SourceTest extends TestCase
{
    /**
     * Folder with emails and the files they include.
     */
    private const string FIXTURES = __DIR__.'/../../../../src/Components/Include/Tests/Fixtures';

    #[Test]
    #[DataProvider('names')]
    public function it_gives_a_view_a_name(string $folder, string $path, string $name): void
    {
        $source = Source::in(self::FIXTURES.$folder, self::FIXTURES.$path);

        $this->assertSame($name, $source->name());
    }

    #[Test]
    #[DataProvider('includes')]
    public function it_finds_the_files_it_includes(string $path, ?string $name): void
    {
        $source = Source::in(self::FIXTURES.'/emails', self::FIXTURES.'/emails/several.mjml');

        $this->assertSame($name, $source->included(Inclusion::of(['path' => $path]))?->name());
    }

    #[Test]
    #[DataProvider('folders')]
    public function it_gives_the_path_from_a_folder(string $folder, string $path): void
    {
        $source = Source::in(self::FIXTURES, self::FIXTURES.'/partials/total price.mjml');

        $this->assertSame($path, $source->pathFrom(Source::resolve(self::FIXTURES.$folder)));
    }

    #[Test]
    public function it_shows_a_path_the_way_users_write_it(): void
    {
        $inside = Source::in(self::FIXTURES, self::FIXTURES.'/emails/several.mjml');
        $outside = Source::in('/', '/shipped.mjml');

        $this->assertSame('src/Components/Include/Tests/Fixtures/emails/several.mjml', Str::after($inside->label(), getcwd().'/'));
        $this->assertStringStartsWith('src/', $inside->label());
        $this->assertStringEndsWith('/shipped.mjml', $outside->label());
    }

    /**
     * Folders with a file in or around them, and its view.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function names(): array
    {
        return [
            'directly in the folder' => ['/emails', '/emails/several.mjml', 'several'],
            'in a folder below it' => ['', '/emails/several.mjml', 'emails/several'],
            'dots' => ['', '/emails/several.v2.MJML', 'emails/several-v2'],
            'another extension' => ['', '/partials/styles.css', 'partials/styles-css'],
        ];
    }

    /**
     * Paths as written, and the views of their files.
     *
     * @return array<string, array{string, string|null}>
     */
    public static function includes(): array
    {
        return [
            'same folder' => ['text.mjml', 'text'],
            'same folder with a dot' => ['./text.mjml', 'text'],
            'another folder' => ['../partials/footer.mjml', 'partials/footer'],
            'encoded characters' => ['../partials/total%20price.mjml', 'partials/total price'],
            'missing file' => ['missing.mjml', null],
            'folder' => ['../partials', null],
        ];
    }

    /**
     * Folders, and the path of a file from there.
     *
     * @return array<string, array{string, string}>
     */
    public static function folders(): array
    {
        return [
            'same folder' => ['/partials', 'total%20price.mjml'],
            'folder around it' => ['', 'partials/total%20price.mjml'],
            'folder next to it' => ['/emails', '../partials/total%20price.mjml'],
            'folder further down' => ['/emails/partials', '../../partials/total%20price.mjml'],
        ];
    }
}
