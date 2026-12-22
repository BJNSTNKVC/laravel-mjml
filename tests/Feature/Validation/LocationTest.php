<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\Validation;

use Bjnstnkvc\Mjml\Tests\TestCase;
use Bjnstnkvc\Mjml\Validation\Location;
use Illuminate\Support\Facades\File;
use Override;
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
