<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\Validation;

use Bjnstnkvc\Mjml\Tests\TestCase;
use Bjnstnkvc\Mjml\Validation\Location;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class LocationTest extends TestCase
{
    /**
     * Folder of the view and its compiled version.
     */
    private string $folder;

    /**
     * Create the folder of the views.
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/mjml-'.bin2hex(random_bytes(8));

        File::makeDirectory("{$this->folder}/compiled", recursive: true);
    }

    /**
     * Remove the folder of the views.
     */
    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    #[Test]
    public function it_finds_the_line_a_tag_was_written_on(): void
    {
        $location = $this->location("<x-mj-text>\n\n<x-mj-text>", "<?php \$component->withName('mj-text'); ?>\n\n\n<?php \$component->withName('mj-text'); ?>");

        $this->assertSame("Line 3 of {$this->folder}/email.blade.php", $location->toString('mj-text'));
    }

    #[Test]
    #[DataProvider('views')]
    public function it_finds_the_line_of_a_tag_without_the_prefix(string $view): void
    {
        $location = $this->location($view, "<?php \$component->withName('mj-text'); ?>\n\n\n<?php \$component->withName('mj-text'); ?>");

        $this->assertSame("Line 3 of {$this->folder}/email.blade.php", $location->toString('mj-text'));
    }

    #[Test]
    public function it_skips_tags_without_the_prefix_when_they_are_turned_off(): void
    {
        Config::set('mjml.tags', false);

        $location = $this->location("<mj-text>\n<x-mj-text>", "\n\n\n<?php \$component->withName('mj-text'); ?>");

        $this->assertSame("Line 2 of {$this->folder}/email.blade.php", $location->toString('mj-text'));
    }

    #[Test]
    public function it_shortens_paths_inside_the_app(): void
    {
        $this->app?->setBasePath($this->folder);

        $location = $this->location('<x-mj-text>', "\n\n\n<?php \$component->withName('mj-text'); ?>");

        $this->assertSame('Line 1 of email.blade.php', $location->toString('mj-text'));
    }

    #[Test]
    public function it_leaves_out_the_line_when_the_view_has_changed(): void
    {
        $location = $this->location('<x-mj-text><x-mj-text>', "\n\n\n<?php \$component->withName('mj-text'); ?>");

        $this->assertSame("{$this->folder}/email.blade.php", $location->toString('mj-text'));
    }

    #[Test]
    public function it_is_empty_without_a_view(): void
    {
        $this->assertSame('', (new Location(__FILE__, 1))->toString('mj-text'));
        $this->assertSame('', (new Location('', 0))->toString('mj-text'));
    }

    #[Test]
    public function it_knows_the_line_in_a_file_that_is_not_a_view(): void
    {
        $this->app?->setBasePath($this->folder);

        $location = Location::inFile("{$this->folder}/partials/footer.mjml", 4);

        $this->assertSame('Line 4 of partials/footer.mjml', $location->toString('mj-text'));
        $this->assertSame('', Location::inFile('', 4)->toString('mj-text'));
    }

    #[Test]
    public function it_finds_the_view_that_was_compiled(): void
    {
        $this->assertSame("{$this->folder}/email.blade.php", $this->location('', '')->view());
        $this->assertSame('footer.mjml', Location::inFile('footer.mjml', 1)->view());
        $this->assertNull((new Location(__FILE__, 1))->view());
    }

    /**
     * Views with their second text on the third line.
     *
     * @return array<string, array{string}>
     */
    public static function views(): array
    {
        return [
            'only tags without it' => ["<mj-text>\n\n<mj-text>"],
            'both kinds of tags' => ["<mj-text>\n\n<x-mj-text>"],
            'tags in a comment' => ["<mj-text>\n{{-- <mj-text> --}}\n<mj-text>"],
            'tags in an echo' => ["<mj-text>{{ '<mj-text>' }}\n\n<mj-text>"],
        ];
    }

    /**
     * Location on the fourth line of a compiled view.
     */
    private function location(string $view, string $compiled): Location
    {
        $path = "{$this->folder}/email.blade.php";
        $file = "{$this->folder}/compiled/email.php";

        file_put_contents($path, $view);
        file_put_contents($file, "{$compiled}<?php /**PATH {$path} ENDPATH**/ ?>");

        return new Location($file, 4);
    }
}
